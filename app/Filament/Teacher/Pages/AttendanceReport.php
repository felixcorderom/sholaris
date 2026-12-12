<?php

namespace App\Filament\Teacher\Pages;

use App\Models\AttendanceRecord;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Support\CurrentSchool;
use App\Support\SchoolLetterhead;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationLabel = 'Asistencia por Sección';

    protected static ?string $title = 'Reporte de Asistencia';

    protected static ?string $navigationGroup = 'Reportes';

    protected static ?int $navigationSort = 40;

    protected static string $view = 'filament.teacher.pages.attendance-report';

    public ?int $subjectId = null;

    public ?int $semesterId = null;

    public string $courseName = '';

    public array $subjectOptions = [];

    public array $semesterOptions = [];

    public array $rows = [];

    public function mount(): void
    {
        $schoolId = app(CurrentSchool::class)->id();

        $this->subjectOptions = Subject::where('teacher_id', Auth::id())
            ->where('school_id', $schoolId)
            ->with('course')
            ->get()
            ->mapWithKeys(fn ($s) => [
                $s->id => $s->name.($s->course ? ' — '.$s->course->name : ''),
            ])
            ->toArray();

        $this->semesterOptions = Semester::where('school_id', $schoolId)
            ->orderByDesc('start_date')
            ->pluck('name', 'id')
            ->toArray();

        $this->semesterId = Semester::where('school_id', $schoolId)
            ->where('is_active', true)
            ->value('id');
    }

    public function updatedSubjectId(): void
    {
        $this->loadReport();
    }

    public function updatedSemesterId(): void
    {
        $this->loadReport();
    }

    public function loadReport(): void
    {
        $this->rows = [];
        $this->courseName = '';

        if (! $this->subjectId || ! $this->semesterId) {
            return;
        }

        $subject = $this->authorizedSubject();
        $this->courseName = $subject->course?->name ?? '';

        $students = Student::where('course_id', $subject->course_id)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $totals = AttendanceRecord::where('subject_id', $this->subjectId)
            ->where('semester_id', $this->semesterId)
            ->where('school_id', app(CurrentSchool::class)->id())
            ->selectRaw('student_id,
                SUM(ausencia_injustificada) as total_ai,
                SUM(ausencia_justificada) as total_aj,
                SUM(tardia_injustificada) as total_ti,
                SUM(tardia_justificada) as total_tj,
                SUM("escape") as total_esc,
                SUM(lessons) as total_lecciones,
                SUM(GREATEST(0, lessons - ausencia_injustificada - ausencia_justificada - "escape")) as total_presente')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        foreach ($students as $student) {
            $t = $totals->get($student->id);

            $this->rows[] = [
                'name' => $student->last_name.', '.$student->first_name,
                'ausencia_injustificada' => (int) ($t->total_ai ?? 0),
                'ausencia_justificada' => (int) ($t->total_aj ?? 0),
                'tardia_injustificada' => (int) ($t->total_ti ?? 0),
                'tardia_justificada' => (int) ($t->total_tj ?? 0),
                'escape' => (int) ($t->total_esc ?? 0),
                // Justified tardies don't cancel unexcused ones (REA).
                'ausencias_generadas' => AttendanceRecord::absencesFromTardies((int) ($t->total_ti ?? 0)),
                'lecciones' => (int) ($t->total_lecciones ?? 0),
                'presente' => (int) ($t->total_presente ?? 0),
            ];
        }
    }

    public function downloadPdf(): ?StreamedResponse
    {
        if (! $this->subjectId || ! $this->semesterId || empty($this->rows)) {
            Notification::make()
                ->title('Nada que exportar')
                ->body('Selecciona una materia y un semestre con registros de asistencia.')
                ->warning()
                ->send();

            return null;
        }

        $subject = $this->authorizedSubject();
        $schoolId = app(CurrentSchool::class)->id();

        $pdf = Pdf::loadView('pdf.attendance-report', [
            'school' => SchoolLetterhead::forSchool($schoolId),
            'subject' => $subject,
            'courseName' => $this->courseName,
            'semesterName' => $this->semesterOptions[$this->semesterId] ?? '',
            'teacherName' => Auth::user()->name ?? '',
            'rows' => $this->rows,
            'generatedAt' => now(),
        ])->setPaper('letter', 'portrait');

        $filename = 'asistencia-'.Str::slug($this->courseName.'-'.$subject->name).'.pdf';

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            $filename
        );
    }

    private function authorizedSubject(): Subject
    {
        $subject = Subject::with('course')
            ->where('teacher_id', Auth::id())
            ->where('school_id', app(CurrentSchool::class)->id())
            ->find($this->subjectId);

        abort_unless($subject, 403);

        return $subject;
    }
}
