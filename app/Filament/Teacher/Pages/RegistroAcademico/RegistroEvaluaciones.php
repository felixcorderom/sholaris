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
use App\Support\AssessmentGrading;
use App\Support\CurrentSchool;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

abstract class RegistroEvaluaciones extends Page
{
    protected const RUBRIC_NAME = '';

    protected const SAVED_TITLE = '';

    protected const DELETED_TITLE = '';

    protected const EXPORT_FILENAME = '';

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

    public bool $rubricActive = false;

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
        $this->rubricActive = false;
        $this->showAssessmentModal = false;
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

    private function resolveRubric(int $subjectId, bool $activeOnly = true): ?EvaluationRubric
    {
        if (! $this->semesterId || ! $this->courseId) {
            return null;
        }

        return EvaluationRubric::where('course_id', $this->courseId)
            ->where('semester_id', $this->semesterId)
            ->where('subject_id', $subjectId)
            ->where('name', static::RUBRIC_NAME)
            ->when($activeOnly, fn (Builder $query) => $query->where('is_active', true))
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

        $rubric = $this->resolveRubric($subjectId, activeOnly: false);

        if (! $rubric) {
            Notification::make()
                ->warning()
                ->title('Componente no configurado')
                ->body('Primero configura "'.static::RUBRIC_NAME.'" en Componentes de Calificación para esta materia, sección y periodo.')
                ->send();

            return;
        }

        $this->rubricConfigured = true;
        $this->rubricActive = $rubric->is_active;
        $this->rubricPercentage = (float) $rubric->percentage;

        $assessments = $this->rubricAssessments($rubric)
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

    // ── Assessment (tarea) definition CRUD ───────────────────────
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
            DB::transaction(function () use ($rubric, $name): void {
                EvaluationRubric::whereKey($rubric->id)->where('is_active', true)->lockForUpdate()->firstOrFail();
                $assessments = $this->rubricAssessments($rubric);
                $attributes = [
                    'name' => $name,
                    'max_points' => $this->assessmentMaxPoints,
                    'weight_percentage' => $this->assessmentWeight,
                ];

                if ($this->editingAssessmentId) {
                    $assessment = $assessments->findOrFail($this->editingAssessmentId);
                    $assessment->update($attributes);

                    $studentIds = $assessment->scores()->whereNotNull('points')->pluck('student_id');
                    $this->recalculateGrades($rubric, $studentIds);

                    return;
                }

                $assessments->create($attributes + [
                    'school_id' => app(CurrentSchool::class)->id(),
                    'teacher_id' => Auth::id(),
                    'course_id' => $rubric->course_id,
                    'subject_id' => $rubric->subject_id,
                    'semester_id' => $rubric->semester_id,
                    'rubric_id' => $rubric->id,
                    'sort_order' => ($assessments->max('sort_order') ?? 0) + 1,
                ]);
            }, 3);

            $this->showAssessmentModal = false;
            $this->loadRoster();

            Notification::make()->success()->title(static::SAVED_TITLE)->send();
        } catch (\DomainException $e) {
            Notification::make()->danger()->title('No se pudo guardar')->body($e->getMessage())->send();
        }
    }

    public function deleteAssessmentAction(): Action
    {
        return Action::make('deleteAssessment')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => 'Eliminar '.($this->assessments[$arguments['assessmentId']]['name'] ?? 'evaluación'))
            ->modalDescription('Se eliminarán los puntajes de esta evaluación y se recalcularán las calificaciones del componente.')
            ->modalSubmitActionLabel('Eliminar evaluación')
            ->action(fn (array $arguments) => $this->deleteAssessment((int) $arguments['assessmentId']));
    }

    public function deleteAssessment(int $assessmentId): void
    {
        $subjectId = $this->resolveSubjectId();
        $rubric = $subjectId ? $this->resolveRubric($subjectId) : null;

        if (! $rubric) {
            return;
        }

        $deleted = DB::transaction(function () use ($rubric, $assessmentId): bool {
            EvaluationRubric::whereKey($rubric->id)->where('is_active', true)->lockForUpdate()->firstOrFail();
            $assessment = $this->rubricAssessments($rubric)->find($assessmentId);

            if (! $assessment) {
                return false;
            }

            $studentIds = $assessment->scores()->whereNotNull('points')->pluck('student_id');
            $assessment->delete();
            $this->recalculateGrades($rubric, $studentIds);

            return true;
        }, 3);

        if ($deleted) {
            $this->loadRoster();
            Notification::make()->success()->title(static::DELETED_TITLE)->send();
        }
    }

    public function saveScore(int $assessmentId, int $studentId): void
    {
        $key = "{$assessmentId}_{$studentId}";
        $value = $this->scores[$key] ?? null;
        $definition = $this->assessments[$assessmentId] ?? null;

        if (! $definition) {
            return;
        }

        // An emptied cell clears the score, so a mistyped one can be undone.
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->clearScore($assessmentId, $studentId);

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
            $subjectId = $this->resolveSubjectId();
            $rubric = $subjectId ? $this->resolveRubric($subjectId) : null;
            abort_unless($rubric, 403);

            DB::transaction(function () use ($rubric, $assessmentId, $studentId, $value): void {
                EvaluationRubric::whereKey($rubric->id)->where('is_active', true)->lockForUpdate()->firstOrFail();
                $assessment = $this->rubricAssessments($rubric)->findOrFail($assessmentId);

                $assessment->scores()->updateOrCreate(
                    ['student_id' => $studentId],
                    ['points' => $value],
                );

                $this->recalculateGrades($rubric, collect([$studentId]));
            }, 3);

            $this->fieldStatus[$key] = 'saved';
        } catch (\Exception) {
            $this->fieldStatus[$key] = 'error';
        }
    }

    private function clearScore(int $assessmentId, int $studentId): void
    {
        $key = "{$assessmentId}_{$studentId}";

        try {
            $subjectId = $this->resolveSubjectId();
            $rubric = $subjectId ? $this->resolveRubric($subjectId) : null;
            abort_unless($rubric, 403);

            DB::transaction(function () use ($rubric, $assessmentId, $studentId): void {
                EvaluationRubric::whereKey($rubric->id)->where('is_active', true)->lockForUpdate()->firstOrFail();
                $assessment = $this->rubricAssessments($rubric)->findOrFail($assessmentId);

                $assessment->scores()->where('student_id', $studentId)->get()->each->delete();

                // Drops the component grade too when this was the student's last score.
                $this->recalculateGrades($rubric, collect([$studentId]));
            }, 3);

            $this->scores[$key] = null;
            $this->fieldStatus[$key] = 'new';
        } catch (\Exception) {
            $this->fieldStatus[$key] = 'error';
        }
    }

    private function rubricAssessments(EvaluationRubric $rubric): Builder
    {
        return Assessment::where('rubric_id', $rubric->id)
            ->where('school_id', app(CurrentSchool::class)->id())
            ->where('teacher_id', Auth::id());
    }

    private function recalculateGrades(EvaluationRubric $rubric, Collection $studentIds): void
    {
        if ($studentIds->isEmpty()) {
            return;
        }

        $assessments = $this->rubricAssessments($rubric)->get()->keyBy('id');
        $scoresByStudent = AssessmentScore::whereIn('assessment_id', $assessments->keys())
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('points')
            ->get()
            ->groupBy('student_id');

        $schoolId = app(CurrentSchool::class)->id();
        $students = Student::whereIn('id', $studentIds)
            ->where('course_id', $rubric->course_id)
            ->where('school_id', $schoolId)
            ->pluck('id');

        foreach ($students as $studentId) {
            $key = [
                'student_id' => $studentId,
                'subject_id' => $rubric->subject_id,
                'rubric_id' => $rubric->id,
                'semester_id' => $rubric->semester_id,
            ];
            $scores = $scoresByStudent->get($studentId);

            if (! $scores) {
                Grade::where($key)->where('school_id', $schoolId)->where('teacher_id', Auth::id())->first()?->delete();

                continue;
            }

            $total = $scores->sum(function (AssessmentScore $score) use ($assessments): float {
                $assessment = $assessments->get($score->assessment_id);

                return AssessmentGrading::contribution(
                    AssessmentGrading::grade((float) $score->points, (float) $assessment->max_points),
                    (float) $assessment->weight_percentage,
                );
            });

            Grade::updateOrCreate($key, [
                'school_id' => $schoolId,
                'teacher_id' => Auth::id(),
                'grade' => self::capTotal($total),
                'grade_date' => now(),
            ]);
        }
    }

    public function computeNota(int $assessmentId, int $studentId): ?float
    {
        $definition = $this->assessments[$assessmentId] ?? null;
        $points = $this->scores["{$assessmentId}_{$studentId}"] ?? null;

        if (! $definition || $points === null || $points === '' || ! is_numeric($points)) {
            return null;
        }

        return AssessmentGrading::grade((float) $points, $definition['max_points']);
    }

    public function computeContribution(int $assessmentId, int $studentId): ?float
    {
        $definition = $this->assessments[$assessmentId] ?? null;
        $nota = $this->computeNota($assessmentId, $studentId);

        if (! $definition || $nota === null) {
            return null;
        }

        return AssessmentGrading::contribution($nota, $definition['weight_percentage']);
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

        return $hasAny ? self::capTotal($total) : null;
    }

    /** Sum of the weights of the loaded assessments; the view warns while it isn't 100. */
    public function getWeightTotalProperty(): float
    {
        return round(array_sum(array_column($this->assessments, 'weight_percentage')), 2);
    }

    private static function capTotal(float $total): float
    {
        return round(min(100, $total), 2);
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
        $subjectId = $this->resolveSubjectId();
        $rubric = $subjectId ? $this->resolveRubric($subjectId, activeOnly: false) : null;

        if (! $rubric || empty($this->students)) {
            Notification::make()->warning()->title('Nada que exportar')->send();

            return null;
        }

        // Export what is saved, not what is on screen: cells edited but not
        // saved yet, or that failed validation, must not reach the file.
        $assessments = $this->rubricAssessments($rubric)->orderBy('sort_order')->orderBy('id')->get();
        $saved = AssessmentScore::whereIn('assessment_id', $assessments->pluck('id'))
            ->whereIn('student_id', array_column($this->students, 'id'))
            ->whereNotNull('points')
            ->get()
            ->mapWithKeys(fn (AssessmentScore $score): array => [
                "{$score->assessment_id}_{$score->student_id}" => (float) $score->points,
            ]);

        $headings = ['Cédula', 'Nombre'];

        foreach ($assessments as $assessment) {
            $headings[] = "Pts {$assessment->name}";
            $headings[] = "Nota {$assessment->name}";
            $headings[] = "% {$assessment->name}";
        }

        $headings[] = '% Porcentaje Final';

        $rows = [];

        foreach ($this->students as $student) {
            $row = [$student['id_number'], $student['name']];
            $total = 0.0;
            $hasAny = false;

            foreach ($assessments as $assessment) {
                $points = $saved->get("{$assessment->id}_{$student['id']}");
                $nota = $points === null ? null : AssessmentGrading::grade($points, (float) $assessment->max_points);
                $contribution = $nota === null ? null : AssessmentGrading::contribution($nota, (float) $assessment->weight_percentage);

                array_push($row, $points, $nota, $contribution);

                if ($contribution !== null) {
                    $hasAny = true;
                    $total += $contribution;
                }
            }

            $row[] = $hasAny ? self::capTotal($total) : null;
            $rows[] = $row;
        }

        return Excel::download(new GridExport($headings, $rows), static::EXPORT_FILENAME);
    }
}
