<?php

namespace App\Filament\Teacher\Pages;

use App\Models\AcademicYear;
use App\Models\EvaluationRubric;
use App\Models\Semester;
use App\Models\Subject;
use App\Support\CurrentSchool;
use App\Support\PassingGrade;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ManageRubrics extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationLabel = 'Componentes Calificación';

    protected static ?string $navigationGroup = 'Calificaciones';

    protected static ?string $title = 'Componentes de Calificación';

    protected static ?int $navigationSort = 10;

    protected static string $view = 'filament.teacher.pages.manage-rubrics';

    /**
     * Fixed rubric categories, in the order they must appear and be saved.
     *
     * @var array<string, string>
     */
    private const COMPONENTS = [
        'trabajo_cotidiano' => 'Trabajo Cotidiano',
        'tareas' => 'Tareas',
        'pruebas' => 'Pruebas',
        'asistencia' => EvaluationRubric::ATTENDANCE_NAME,
        'proyectos' => 'Proyectos',
    ];

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(array_merge(
            [
                'academic_year_id' => null,
                'subject_name' => null,
                'section_course_ids' => [],
            ],
            array_fill_keys(array_keys(self::COMPONENTS), 0),
        ));
    }

    public function form(Form $form): Form
    {
        $schoolId = app(CurrentSchool::class)->id();
        $teacherId = Auth::id();

        $academicYears = AcademicYear::where('school_id', $schoolId)
            ->orderByDesc('start_date')
            ->pluck('name', 'id');

        $subjectNames = Subject::where('teacher_id', $teacherId)
            ->where('school_id', $schoolId)
            ->whereNotNull('course_id')
            ->orderBy('name')
            ->distinct()
            ->pluck('name', 'name');

        return $form
            ->schema([
                Forms\Components\Section::make('Seleccionar Materia y Secciones')
                    ->icon('heroicon-o-academic-cap')
                    ->schema([
                        Forms\Components\Select::make('academic_year_id')
                            ->label('Curso Lectivo')
                            ->options($academicYears)
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('section_course_ids', [])),
                        Forms\Components\Select::make('subject_name')
                            ->label('Asignatura')
                            ->options($subjectNames)
                            ->required()
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('section_course_ids', [])),
                        Forms\Components\CheckboxList::make('section_course_ids')
                            ->label('Sección')
                            ->options(function (Get $get) use ($schoolId, $teacherId) {
                                $name = $get('subject_name');
                                if (! $name) {
                                    return [];
                                }

                                return Subject::where('teacher_id', $teacherId)
                                    ->where('school_id', $schoolId)
                                    ->where('name', $name)
                                    ->whereNotNull('course_id')
                                    ->with('course')
                                    ->get()
                                    ->pluck('course.display_name', 'course_id');
                            })
                            ->columns(2)
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => $this->loadExisting($get, $set))
                            ->helperText('Selecciona las secciones que recibirán esta configuración.'),
                        Forms\Components\Placeholder::make('update_scope')
                            ->label('Períodos que se actualizarán')
                            ->content(function (Get $get): string {
                                $academicYearId = $get('academic_year_id');

                                if (! $academicYearId) {
                                    return 'Selecciona un año lectivo.';
                                }

                                $periods = Semester::where('academic_year_id', $academicYearId)
                                    ->where('school_id', app(CurrentSchool::class)->id())
                                    ->orderBy('start_date')
                                    ->get(['name', 'end_date']);

                                if ($periods->isEmpty()) {
                                    return 'El año elegido todavía no tiene períodos.';
                                }

                                $ended = $periods->filter(fn (Semester $semester): bool => $semester->end_date->lt(today()));

                                return $periods->pluck('name')->implode(', ')
                                    .($ended->isEmpty() ? '' : '. Los períodos ya terminados ('.$ended->pluck('name')->implode(', ').') solo se configuran si todavía no tienen componentes; los que ya tienen se mantienen para no cambiar notas cerradas.');
                            })
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Componentes de Calificación')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->schema([
                        Forms\Components\TextInput::make('trabajo_cotidiano')
                            ->label('% Trabajo Cotidiano')
                            ->numeric()->minValue(0)->maxValue(100)->required()
                            ->live(onBlur: true)->suffix('%'),
                        Forms\Components\TextInput::make('tareas')
                            ->label('% Tareas')
                            ->numeric()->minValue(0)->maxValue(100)->required()
                            ->live(onBlur: true)->suffix('%'),
                        Forms\Components\TextInput::make('pruebas')
                            ->label('% Pruebas')
                            ->numeric()->minValue(0)->maxValue(100)->required()
                            ->live(onBlur: true)->suffix('%'),
                        Forms\Components\TextInput::make('asistencia')
                            ->label('% Asistencia')
                            ->numeric()->minValue(0)->maxValue(100)->required()
                            ->live(onBlur: true)->suffix('%'),
                        Forms\Components\TextInput::make('proyectos')
                            ->label('% Proyectos')
                            ->numeric()->minValue(0)->maxValue(100)->required()
                            ->live(onBlur: true)->suffix('%'),
                        Forms\Components\Placeholder::make('total')
                            ->label('% Total')
                            ->content(function (Get $get) {
                                $total = collect(array_keys(self::COMPONENTS))
                                    ->sum(fn ($field) => (float) ($get($field) ?? 0));

                                $difference = round(100 - $total, 2);

                                return match (true) {
                                    $difference > 0 => 'Falta asignar '.number_format($difference, 2).' %',
                                    $difference < 0 => 'Reduce el total en '.number_format(abs($difference), 2).' %',
                                    default => '100 % asignado',
                                };
                            }),
                        Forms\Components\Placeholder::make('passing_grade')
                            ->label('Nota de Aprobación')
                            ->content(fn (): string => rtrim(rtrim(number_format(app(PassingGrade::class)->forSchool(app(CurrentSchool::class)->id()), 2), '0'), '.')
                                .' — la define la administración en Configuración del Centro.'),
                        Forms\Components\Placeholder::make('inactive_components')
                            ->label('Componentes con peso cero')
                            ->content(fn (Get $get): string => collect(self::COMPONENTS)
                                ->filter(fn (string $name, string $field): bool => (float) $get($field) === 0.0)
                                ->values()
                                ->implode(', ') ?: 'Todos los componentes tienen peso.')
                            ->columnSpanFull(),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    private function loadExisting(Get $get, Set $set): void
    {
        foreach (array_keys(self::COMPONENTS) as $field) {
            $set($field, 0);
        }

        $courseIds = $get('section_course_ids') ?? [];
        $academicYearId = $get('academic_year_id');
        $subjectName = $get('subject_name');

        if (count($courseIds) !== 1 || ! $academicYearId || ! $subjectName) {
            return;
        }

        $schoolId = app(CurrentSchool::class)->id();
        $courseId = $courseIds[0];

        $subject = Subject::where('teacher_id', Auth::id())
            ->where('school_id', $schoolId)
            ->where('course_id', $courseId)
            ->where('name', $subjectName)
            ->first();

        if (! $subject) {
            return;
        }

        $semesterIds = Semester::where('academic_year_id', $academicYearId)
            ->where('school_id', $schoolId)
            ->pluck('id');

        $existing = EvaluationRubric::where('course_id', $courseId)
            ->where('subject_id', $subject->id)
            ->whereIn('semester_id', $semesterIds)
            ->get()
            ->keyBy('name');

        if ($existing->isEmpty()) {
            return;
        }

        foreach (self::COMPONENTS as $field => $rubricName) {
            if ($existing->has($rubricName)) {
                $set($field, $existing[$rubricName]->is_active ? (float) $existing[$rubricName]->percentage : 0);
            }
        }
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $courseIds = $data['section_course_ids'] ?? [];
        $academicYearId = $data['academic_year_id'] ?? null;
        $subjectName = $data['subject_name'] ?? null;

        if (empty($courseIds) || ! $academicYearId || ! $subjectName) {
            Notification::make()
                ->danger()
                ->title('Datos incompletos')
                ->body('Selecciona curso lectivo, materia y al menos una sección.')
                ->send();

            return;
        }

        $components = [];
        foreach (self::COMPONENTS as $field => $rubricName) {
            $components[$rubricName] = (float) $data[$field];
        }

        $total = array_sum($components);
        if (abs($total - 100) > 0.01) {
            Notification::make()
                ->danger()
                ->title('Error en porcentajes')
                ->body("La suma de los porcentajes es {$total}%. Debe ser exactamente 100%.")
                ->send();

            return;
        }

        $schoolId = app(CurrentSchool::class)->id();
        $passingGrade = app(PassingGrade::class)->forSchool($schoolId);
        $teacherId = Auth::id();

        $semesters = Semester::where('academic_year_id', $academicYearId)
            ->where('school_id', $schoolId)
            ->get(['id', 'end_date']);
        $semesterIds = $semesters->pluck('id');
        $endedSemesterIds = $semesters->filter(fn (Semester $semester): bool => $semester->end_date->lt(today()))->pluck('id')->all();

        if ($semesterIds->isEmpty()) {
            Notification::make()
                ->danger()
                ->title('Sin semestres')
                ->body('El curso lectivo seleccionado no tiene semestres configurados.')
                ->send();

            return;
        }

        $savedSections = 0;
        $keptSemesters = 0;

        DB::transaction(function () use ($courseIds, $semesterIds, $endedSemesterIds, $subjectName, $components, $passingGrade, $schoolId, $teacherId, &$savedSections, &$keptSemesters) {
            foreach ($courseIds as $courseId) {
                $courseId = (int) $courseId;

                $subject = Subject::where('teacher_id', $teacherId)
                    ->where('school_id', $schoolId)
                    ->where('course_id', $courseId)
                    ->where('name', $subjectName)
                    ->first();

                if (! $subject) {
                    continue;
                }

                foreach ($semesterIds as $semesterId) {
                    // A semester that already ended keeps the components its
                    // grades were given with; it's only set up if it has none.
                    if (in_array($semesterId, $endedSemesterIds, true)
                        && EvaluationRubric::where('course_id', $courseId)->where('semester_id', $semesterId)->where('subject_id', $subject->id)->exists()) {
                        $keptSemesters++;

                        continue;
                    }

                    $sortOrder = 0;
                    foreach ($components as $name => $percentage) {
                        $identity = [
                            'course_id' => $courseId,
                            'semester_id' => $semesterId,
                            'subject_id' => $subject->id,
                            'name' => $name,
                        ];

                        if ($percentage <= 0) {
                            EvaluationRubric::where($identity)->where('is_active', true)->update(['is_active' => false]);

                            continue;
                        }

                        EvaluationRubric::updateOrCreate($identity, [
                            'is_active' => true,
                            'percentage' => $percentage,
                            'passing_grade' => $passingGrade,
                            'sort_order' => $sortOrder++,
                        ]);
                    }
                }

                $savedSections++;
            }
        });

        if ($savedSections === 0) {
            Notification::make()
                ->danger()
                ->title('Acceso denegado')
                ->body('No tienes acceso a ninguna de las secciones seleccionadas.')
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title('Componentes guardados')
            ->body("Se guardaron los componentes de calificación para {$savedSections} sección(es)."
                .($keptSemesters > 0 ? ' Los períodos ya terminados que tenían componentes no se modificaron.' : ''))
            ->send();
    }
}
