<?php

namespace App\Filament\Teacher\Pages;

use App\Exports\FinalGradesExport;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Subject;
use App\Support\CurrentSchool;
use App\Support\FinalGradeReport;
use App\Support\SchoolLetterhead;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GradeReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Reporte de calificaciones';

    protected static ?string $title = 'Reporte de calificaciones';

    protected static ?string $navigationGroup = 'Reportes';

    protected static ?int $navigationSort = 41;

    protected static ?string $slug = 'reporte-calificaciones';

    protected static string $view = 'filament.teacher.pages.grade-report';

    public ?int $subjectId = null;

    public ?int $semesterId = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->isTeacher() ?? false;
    }

    public function mount(): void
    {
        $this->semesterId = $this->semesters()->where('is_active', true)->value('id');
    }

    #[Computed]
    public function subjectOptions(): array
    {
        return $this->subjects()
            ->with('course')
            ->orderBy('name')
            ->orderBy('course_id')
            ->get()
            ->mapWithKeys(fn (Subject $subject) => [$subject->id => $subject->name.' · '.$subject->course->name])
            ->all();
    }

    #[Computed]
    public function semesterOptions(): array
    {
        return $this->semesters()
            ->with('academicYear')
            ->orderByDesc('start_date')
            ->get()
            ->mapWithKeys(fn (Semester $semester) => [
                $semester->id => self::semesterLabel(
                    $semester->name,
                    $semester->academicYear?->name ?? $semester->start_date?->format('Y'),
                ),
            ])
            ->all();
    }

    #[Computed]
    public function report(): ?array
    {
        abort_unless(static::canAccess(), 403);

        if (! $this->subjectId || ! $this->semesterId) {
            return null;
        }

        $subject = $this->subjects()->with('course')->find($this->subjectId);
        $semester = $this->semesters()->with('academicYear')->find($this->semesterId);

        abort_unless($subject && $semester, 403);

        return app(FinalGradeReport::class)->build($subject, $semester);
    }

    #[Computed]
    public function attendanceRubric(): ?EvaluationRubric
    {
        return $this->report['attendance'] ?? null;
    }

    public function registerAttendanceAction(): Action
    {
        return Action::make('registerAttendance')
            ->modalHeading(fn (array $arguments) => 'Asistencia de '.$this->attendanceRow($arguments)['name'])
            ->modalSubmitActionLabel('Guardar asistencia')
            ->fillForm(function (array $arguments): array {
                $component = $this->attendanceRow($arguments)['components'][$this->attendanceRubric->id];

                return ['points' => $component['contribution']];
            })
            ->form(function (): array {
                abort_unless($this->attendanceRubric, 403);
                $maximum = (float) $this->attendanceRubric->percentage;

                return [
                    TextInput::make('points')
                        ->label('Puntos de asistencia')
                        ->numeric()
                        ->required()
                        ->minValue(0)
                        ->maxValue($maximum)
                        ->step(0.01)
                        ->rule('decimal:0,2')
                        ->suffix("de {$maximum} puntos")
                        ->helperText('Ingresa el máximo para otorgar el aporte completo de asistencia.'),
                ];
            })
            ->action(function (array $data, array $arguments): void {
                $student = $this->attendanceRow($arguments);
                $attendance = $this->attendanceRubric;

                DB::transaction(function () use ($data, $student, $attendance): void {
                    $rubric = EvaluationRubric::whereKey($attendance->id)
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $rubric || $rubric->percentage !== $attendance->percentage) {
                        throw ValidationException::withMessages([
                            $this->getMountedActionForm()->getStatePath().'.points' => 'La configuración de asistencia cambió. Vuelve a abrir el registro.',
                        ]);
                    }

                    Grade::updateOrCreate([
                        'school_id' => app(CurrentSchool::class)->id(),
                        'subject_id' => $this->subjectId,
                        'semester_id' => $this->semesterId,
                        'rubric_id' => $rubric->id,
                        'student_id' => $student['id'],
                    ], [
                        'teacher_id' => Auth::id(),
                        'grade' => $rubric->gradeForContribution((float) $data['points']),
                        'grade_date' => now()->toDateString(),
                    ]);
                }, 3);

                unset($this->report, $this->attendanceRubric);

                Notification::make()->title('Asistencia guardada')->success()->send();
            });
    }

    public function downloadPdf(): ?StreamedResponse
    {
        $report = $this->report;
        if (empty($report['rows'])) {
            return null;
        }

        $pdf = Pdf::loadView('pdf.grade-report', [
            'report' => $report,
            'school' => SchoolLetterhead::forSchool(app(CurrentSchool::class)->id()),
            'teacher' => Auth::user()->name,
        ])->setPaper('letter', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            $this->filename($report).'.pdf',
        );
    }

    public function downloadExcel(): ?BinaryFileResponse
    {
        $report = $this->report;
        if (empty($report['rows'])) {
            return null;
        }

        $school = SchoolLetterhead::forSchool(app(CurrentSchool::class)->id());
        $previousBinder = Cell::getValueBinder();

        try {
            return Excel::download(
                new FinalGradesExport($report, $school['name'], Auth::user()->name),
                $this->filename($report).'.xlsx',
            );
        } finally {
            Cell::setValueBinder($previousBinder);
        }
    }

    private function subjects(): Builder
    {
        $schoolId = app(CurrentSchool::class)->id();

        return Subject::where('school_id', $schoolId)
            ->where('teacher_id', Auth::id())
            ->whereHas('course', fn (Builder $query) => $query->where('school_id', $schoolId));
    }

    private function attendanceRow(array $arguments): array
    {
        abort_unless(
            $this->attendanceRubric
                && (int) ($arguments['subjectId'] ?? 0) === $this->subjectId
                && (int) ($arguments['semesterId'] ?? 0) === $this->semesterId,
            403,
        );

        $row = collect($this->report['rows'])->firstWhere('id', (int) ($arguments['studentId'] ?? 0));

        abort_unless($row, 403);

        return $row;
    }

    private function semesters(): Builder
    {
        return Semester::where('school_id', app(CurrentSchool::class)->id());
    }

    private function filename(array $report): string
    {
        return 'calificaciones-'.Str::slug(implode(' ', [
            $report['subject'], $report['course'], self::semesterLabel($report['semester'], $report['year']),
        ]));
    }

    private static function semesterLabel(string $name, ?string $year): string
    {
        return $year && ! Str::contains($name, $year) ? $name.' · '.$year : $name;
    }
}
