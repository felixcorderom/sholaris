<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

use App\Exports\GridExport;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\SectionObservation;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Support\CurrentSchool;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RegistroProyectos extends Page
{
    protected static string $view = 'filament.teacher.pages.registro-academico.registro-proyectos';

    protected static ?string $navigationGroup = 'Registro Académico';

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationLabel = 'Registro Proyectos';

    protected static ?string $title = 'Registro de Etapas de Proyectos';

    protected static ?int $navigationSort = 70;

    private const RUBRIC_NAME = 'Proyectos';

    // ── Filters ────────────────────────────────────────────────
    public ?int $academicYearId = null;

    public ?string $subjectName = null;

    public ?int $courseId = null;

    public ?int $semesterId = null;

    // ── Roster / assessments ──────────────────────────────────
    public array $students = [];

    /** @var array<int, array{name: string, max_points: float, weight_percentage: float}> */
    public array $assessments = [];

    /** @var array<string, mixed> keyed by "{assessmentId}_{studentId}" */
    public array $scores = [];

    /** @var array<string, string> keyed by "{assessmentId}_{studentId}" */
    public array $fieldStatus = [];

    public ?float $rubricPercentage = null;

    public bool $rubricConfigured = false;

    // ── Observations ───────────────────────────────────────────
    public string $observationNote = '';

    // ── New/edit assessment modal ───────────────────────────────
    public bool $showAssessmentModal = false;

    public ?int $editingAssessmentId = null;

    public string $assessmentName = '';

    public ?float $assessmentMaxPoints = null;

    public ?float $assessmentWeight = null;

    public function mount(): void
    {
        $schoolId = app(CurrentSchool::class)->id();

        $this->academicYearId = AcademicYear::where('school_id', $schoolId)
            ->where('is_active', true)
            ->value('id')
            ?? AcademicYear::where('school_id', $schoolId)->orderByDesc('start_date')->value('id');
    }

    // ── Options for the filter row ────────────────────────────
    public function getAcademicYearNameProperty(): ?string
    {
        return AcademicYear::find($this->academicYearId)?->name;
    }

    public function getSubjectOptionsProperty(): array
    {
        $schoolId = app(CurrentSchool::class)->id();

        return Subject::where('teacher_id', Auth::id())
            ->where('school_id', $schoolId)
            ->whereNotNull('course_id')
            ->orderBy('name')
            ->distinct()
            ->pluck('name', 'name')
            ->toArray();
    }

    public function getCourseOptionsProperty(): array
    {
        if (! $this->subjectName) {
            return [];
        }

        $schoolId = app(CurrentSchool::class)->id();

        return Subject::where('teacher_id', Auth::id())
            ->where('school_id', $schoolId)
            ->where('name', $this->subjectName)
            ->whereNotNull('course_id')
            ->with('course')
            ->get()
            ->pluck('course.display_name', 'course_id')
            ->toArray();
    }

    public function getSemesterOptionsProperty(): array
    {
        $schoolId = app(CurrentSchool::class)->id();

        return Semester::where('school_id', $schoolId)
            ->where('academic_year_id', $this->academicYearId)
            ->orderBy('start_date')
            ->pluck('name', 'id')
            ->toArray();
    }

    // ── Reactivity ─────────────────────────────────────────────
    public function updatedSubjectName(): void
    {
        $this->courseId = null;
        $this->resetRoster();
    }

    public function updatedCourseId(): void
    {
        $this->loadRoster();
    }

    public function updatedSemesterId(): void
    {
        $this->loadRoster();
    }

    private function resetRoster(): void
    {
        $this->students = [];
        $this->assessments = [];
        $this->scores = [];
        $this->fieldStatus = [];
        $this->rubricPercentage = null;
        $this->rubricConfigured = false;
        $this->observationNote = '';
    }

    /**
     * Livewire only persists public properties across requests, so the
     * matched subject can't be cached in an instance property between
     * loadRoster() (one request) and saveScore() (a later request) — it's
     * resolved fresh from the current filters every time instead.
     */
    private function resolveSubjectId(): ?int
    {
        if (! $this->courseId || ! $this->subjectName) {
            return null;
        }

        return Subject::where('teacher_id', Auth::id())
            ->where('school_id', app(CurrentSchool::class)->id())
            ->where('course_id', $this->courseId)
            ->where('name', $this->subjectName)
            ->value('id');
    }

    private function resolveRubric(int $subjectId): ?EvaluationRubric
    {
        if (! $this->semesterId || ! $this->courseId) {
            return null;
        }

        return EvaluationRubric::where('course_id', $this->courseId)
            ->where('semester_id', $this->semesterId)
            ->where('subject_id', $subjectId)
            ->where('name', self::RUBRIC_NAME)
            ->first();
    }

    // ── Data loading ───────────────────────────────────────────
    public function loadRoster(): void
    {
        $this->resetRoster();

        if (! $this->courseId || ! $this->semesterId || ! $this->subjectName) {
            return;
        }

        $schoolId = app(CurrentSchool::class)->id();

        $subjectId = $this->resolveSubjectId();

        if (! $subjectId) {
            abort(403);
        }

        $rubric = $this->resolveRubric($subjectId);

        if (! $rubric) {
            Notification::make()
                ->warning()
                ->title('Componente no configurado')
                ->body('Primero configura "Proyectos" en Componentes de Calificación para esta materia, sección y periodo.')
                ->send();

            return;
        }

        $this->rubricConfigured = true;
        $this->rubricPercentage = (float) $rubric->percentage;

        $assessments = Assessment::where('rubric_id', $rubric->id)
            ->where('teacher_id', Auth::id())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($assessments as $assessment) {
            $this->assessments[$assessment->id] = [
                'name' => $assessment->name,
                'max_points' => (float) $assessment->max_points,
                'weight_percentage' => (float) $assessment->weight_percentage,
            ];
        }

        $students = Student::where('course_id', $this->courseId)
            ->where('school_id', $schoolId)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        foreach ($students as $student) {
            $this->students[] = [
                'id' => $student->id,
                'id_number' => $student->id_number,
                'name' => mb_strtoupper(trim($student->last_name.' '.$student->first_name)),
            ];
        }

        if ($assessments->isNotEmpty() && $students->isNotEmpty()) {
            $existing = AssessmentScore::whereIn('assessment_id', $assessments->pluck('id'))
                ->whereIn('student_id', $students->pluck('id'))
                ->get();

            foreach ($existing as $score) {
                $key = "{$score->assessment_id}_{$score->student_id}";
                $this->scores[$key] = $score->points !== null ? (float) $score->points : null;
                $this->fieldStatus[$key] = $score->points !== null ? 'db' : 'new';
            }
        }

        $observation = SectionObservation::where('course_id', $this->courseId)
            ->where('subject_id', $subjectId)
            ->where('semester_id', $this->semesterId)
            ->first();

        $this->observationNote = $observation->note ?? '';
    }

    public function updatedScores($value, $key): void
    {
        if (isset($this->fieldStatus[$key])) {
            $this->fieldStatus[$key] = 'modified';
        }
    }

    // ── Assessment (etapa) definition CRUD ───────────────────────
    public function openNewAssessment(): void
    {
        $this->editingAssessmentId = null;
        $this->assessmentName = '';
        $this->assessmentMaxPoints = null;
        $this->assessmentWeight = null;
        $this->showAssessmentModal = true;
    }

    public function openEditAssessment(int $assessmentId): void
    {
        $definition = $this->assessments[$assessmentId] ?? null;

        if (! $definition) {
            return;
        }

        $this->editingAssessmentId = $assessmentId;
        $this->assessmentName = $definition['name'];
        $this->assessmentMaxPoints = $definition['max_points'];
        $this->assessmentWeight = $definition['weight_percentage'];
        $this->showAssessmentModal = true;
    }

    public function closeAssessmentModal(): void
    {
        $this->showAssessmentModal = false;
    }

    public function saveAssessment(): void
    {
        $subjectId = $this->resolveSubjectId();

        if (! $subjectId || ! $this->courseId || ! $this->semesterId) {
            return;
        }

        $name = trim($this->assessmentName);

        if (
            $name === ''
            || ! is_numeric($this->assessmentMaxPoints) || $this->assessmentMaxPoints <= 0
            || ! is_numeric($this->assessmentWeight) || $this->assessmentWeight <= 0 || $this->assessmentWeight > 100
        ) {
            Notification::make()
                ->danger()
                ->title('Datos inválidos')
                ->body('Verifica el nombre, el puntaje máximo (mayor a 0) y el porcentaje (entre 0 y 100).')
                ->send();

            return;
        }

        $rubric = $this->resolveRubric($subjectId);

        if (! $rubric) {
            return;
        }

        try {
            $schoolId = app(CurrentSchool::class)->id();

            if ($this->editingAssessmentId) {
                $assessment = Assessment::where('id', $this->editingAssessmentId)
                    ->where('teacher_id', Auth::id())
                    ->where('school_id', $schoolId)
                    ->firstOrFail();

                $assessment->update([
                    'name' => $name,
                    'max_points' => $this->assessmentMaxPoints,
                    'weight_percentage' => $this->assessmentWeight,
                ]);
            } else {
                $sortOrder = Assessment::where('rubric_id', $rubric->id)
                    ->where('teacher_id', Auth::id())
                    ->max('sort_order');

                Assessment::create([
                    'school_id' => $schoolId,
                    'teacher_id' => Auth::id(),
                    'course_id' => $this->courseId,
                    'subject_id' => $subjectId,
                    'semester_id' => $this->semesterId,
                    'rubric_id' => $rubric->id,
                    'name' => $name,
                    'max_points' => $this->assessmentMaxPoints,
                    'weight_percentage' => $this->assessmentWeight,
                    'sort_order' => ($sortOrder ?? 0) + 1,
                ]);
            }

            $this->showAssessmentModal = false;
            $this->loadRoster();
            $this->recalculateAllStudents();

            Notification::make()->success()->title('Etapa guardada correctamente')->send();
        } catch (\DomainException $e) {
            Notification::make()->danger()->title('No se pudo guardar')->body($e->getMessage())->send();
        }
    }

    public function deleteAssessment(int $assessmentId): void
    {
        $schoolId = app(CurrentSchool::class)->id();

        $assessment = Assessment::where('id', $assessmentId)
            ->where('teacher_id', Auth::id())
            ->where('school_id', $schoolId)
            ->first();

        if (! $assessment) {
            return;
        }

        $assessment->delete();

        $this->loadRoster();
        $this->recalculateAllStudents();

        Notification::make()->success()->title('Etapa eliminada')->send();
    }

    // ── Save per-student, per-assessment score ──────────────────
    public function saveScore(int $assessmentId, int $studentId): void
    {
        $key = "{$assessmentId}_{$studentId}";
        $value = $this->scores[$key] ?? null;

        if ($value === null || $value === '') {
            return;
        }

        $definition = $this->assessments[$assessmentId] ?? null;

        if (! $definition) {
            return;
        }

        if (! is_numeric($value) || $value < 0 || $value > $definition['max_points']) {
            $this->fieldStatus[$key] = 'error';

            Notification::make()
                ->danger()
                ->title('Valor inválido')
                ->body("El puntaje debe estar entre 0 y {$definition['max_points']}.")
                ->send();

            return;
        }

        try {
            $schoolId = app(CurrentSchool::class)->id();

            $hasAccess = Student::whereKey($studentId)
                ->where('course_id', $this->courseId)
                ->where('school_id', $schoolId)
                ->exists();

            abort_unless($hasAccess, 403);

            AssessmentScore::updateOrCreate(
                ['assessment_id' => $assessmentId, 'student_id' => $studentId],
                ['points' => $value]
            );

            $this->fieldStatus[$key] = 'saved';

            $this->recalculateStudentGrade($studentId);
        } catch (\Exception) {
            $this->fieldStatus[$key] = 'error';
        }
    }

    private function recalculateStudentGrade(int $studentId): void
    {
        $subjectId = $this->resolveSubjectId();

        if (! $subjectId || ! $this->semesterId || ! $this->courseId || empty($this->assessments)) {
            return;
        }

        $rubric = $this->resolveRubric($subjectId);

        if (! $rubric) {
            return;
        }

        $hasAnyScore = AssessmentScore::where('student_id', $studentId)
            ->whereIn('assessment_id', array_keys($this->assessments))
            ->whereNotNull('points')
            ->exists();

        if (! $hasAnyScore) {
            return;
        }

        $total = $this->computeFinalPercentage($studentId);

        $schoolId = app(CurrentSchool::class)->id();

        Grade::updateOrCreate(
            [
                'student_id' => $studentId,
                'subject_id' => $subjectId,
                'rubric_id' => $rubric->id,
                'semester_id' => $this->semesterId,
            ],
            [
                'school_id' => $schoolId,
                'teacher_id' => Auth::id(),
                'grade' => $total,
                'grade_date' => now(),
            ]
        );
    }

    private function recalculateAllStudents(): void
    {
        foreach ($this->students as $student) {
            $this->recalculateStudentGrade($student['id']);
        }
    }

    // ── Presentation helpers ─────────────────────────────────────
    public function computeNota(int $assessmentId, int $studentId): ?float
    {
        $definition = $this->assessments[$assessmentId] ?? null;
        $points = $this->scores["{$assessmentId}_{$studentId}"] ?? null;

        if (! $definition || $points === null || $points === '' || ! is_numeric($points)) {
            return null;
        }

        return round(((float) $points / $definition['max_points']) * 100, 2);
    }

    public function computeContribution(int $assessmentId, int $studentId): ?float
    {
        $definition = $this->assessments[$assessmentId] ?? null;
        $nota = $this->computeNota($assessmentId, $studentId);

        if (! $definition || $nota === null) {
            return null;
        }

        return round($nota * ($definition['weight_percentage'] / 100), 2);
    }

    public function computeFinalPercentage(int $studentId): ?float
    {
        if (empty($this->assessments)) {
            return null;
        }

        $total = 0.0;
        $hasAny = false;

        foreach (array_keys($this->assessments) as $assessmentId) {
            $contribution = $this->computeContribution($assessmentId, $studentId);

            if ($contribution === null) {
                continue;
            }

            $hasAny = true;
            $total += $contribution;
        }

        return $hasAny ? round(min(100, $total), 2) : null;
    }

    public function getFieldClass(string $key): string
    {
        return match ($this->fieldStatus[$key] ?? 'new') {
            'db' => 'f-db',
            'modified' => 'f-modified',
            'saved' => 'f-saved',
            'error' => 'f-error',
            default => 'f-new',
        };
    }

    // ── Observations ─────────────────────────────────────────────
    public function saveObservation(): void
    {
        $subjectId = $this->resolveSubjectId();

        if (! $subjectId || ! $this->courseId || ! $this->semesterId) {
            Notification::make()
                ->warning()
                ->title('Nada que guardar')
                ->body('Selecciona Asignatura, Sección y Periodo primero.')
                ->send();

            return;
        }

        $schoolId = app(CurrentSchool::class)->id();

        SectionObservation::updateOrCreate(
            ['course_id' => $this->courseId, 'subject_id' => $subjectId, 'semester_id' => $this->semesterId],
            ['school_id' => $schoolId, 'teacher_id' => Auth::id(), 'note' => $this->observationNote]
        );

        Notification::make()->success()->title('Observaciones guardadas')->send();
    }

    // ── Excel export ─────────────────────────────────────────────
    public function downloadExcel(): ?BinaryFileResponse
    {
        if (empty($this->students)) {
            Notification::make()->warning()->title('Nada que exportar')->send();

            return null;
        }

        $headings = ['Cédula', 'Nombre'];

        foreach ($this->assessments as $definition) {
            $headings[] = "Pts {$definition['name']}";
            $headings[] = "Nota {$definition['name']}";
            $headings[] = "% {$definition['name']}";
        }

        $headings[] = '% Porcentaje Final';

        $rows = [];

        foreach ($this->students as $student) {
            $row = [$student['id_number'], $student['name']];

            foreach (array_keys($this->assessments) as $assessmentId) {
                $row[] = $this->scores["{$assessmentId}_{$student['id']}"] ?? null;
                $row[] = $this->computeNota($assessmentId, $student['id']);
                $row[] = $this->computeContribution($assessmentId, $student['id']);
            }

            $row[] = $this->computeFinalPercentage($student['id']);

            $rows[] = $row;
        }

        return Excel::download(new GridExport($headings, $rows), 'registro-proyectos.xlsx');
    }
}
