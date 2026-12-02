<?php

namespace App\Filament\Teacher\Pages\RegistroAcademico;

use App\Models\AcademicYear;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Support\CurrentSchool;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class EvaluacionTrabajoCotidiano extends Page
{
    protected static string $view = 'filament.teacher.pages.registro-academico.evaluacion-trabajo-cotidiano';

    protected static ?string $navigationGroup = 'Calificaciones';

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Evaluación de Trabajo Cotidiano';

    protected static ?string $title = 'Evaluación de Trabajo Cotidiano';

    protected static ?int $navigationSort = 40;

    private const RUBRIC_NAME = 'Trabajo Cotidiano';

    // ── Filters ────────────────────────────────────────────────
    public ?int $academicYearId = null;

    public ?string $subjectName = null;

    public ?int $courseId = null;

    public ?int $semesterId = null;

    // ── Roster ─────────────────────────────────────────────────
    public array $students = [];

    public array $percentages = [];

    public array $fieldStatus = [];

    public bool $rubricActive = false;

    public float $rubricPercentage = 0.0;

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
        $this->students = [];
        $this->percentages = [];
        $this->fieldStatus = [];
        $this->rubricActive = false;
        $this->rubricPercentage = 0.0;
    }

    public function updatedCourseId(): void
    {
        $this->loadRoster();
    }

    public function updatedSemesterId(): void
    {
        $this->loadRoster();
    }

    public function updatedPercentages($value, $key): void
    {
        if (isset($this->fieldStatus[$key])) {
            $this->fieldStatus[$key] = 'modified';
        }
    }

    // ── Data loading ───────────────────────────────────────────

    /**
     * Livewire only persists public properties across requests, so the
     * matched subject/rubric can't be cached in an instance property between
     * loadRoster() (one request) and saveField() (a later request) — they're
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

    public function loadRoster(): void
    {
        $this->students = [];
        $this->percentages = [];
        $this->fieldStatus = [];
        $this->rubricActive = false;
        $this->rubricPercentage = 0.0;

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
                ->body('Primero configura "Trabajo Cotidiano" en Componentes de Calificación para esta materia, sección y periodo.')
                ->send();

            return;
        }

        $students = Student::where('course_id', $this->courseId)
            ->where('school_id', $schoolId)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $this->rubricActive = $rubric->is_active;
        $this->rubricPercentage = (float) $rubric->percentage;
        $existing = Grade::where('subject_id', $subjectId)
            ->where('rubric_id', $rubric->id)
            ->where('semester_id', $this->semesterId)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        foreach ($students as $student) {
            $this->students[] = [
                'id' => $student->id,
                'id_number' => $student->id_number,
                'name' => mb_strtoupper(trim($student->last_name.' '.$student->first_name)),
            ];

            $grade = $existing->get($student->id);
            $this->percentages[$student->id] = $grade ? $rubric->contributionForGrade((float) $grade->grade) : null;
            $this->fieldStatus[$student->id] = $grade ? 'db' : 'new';
        }
    }

    // ── Save per-student percentage ─────────────────────────────
    public function saveField(int $studentId): void
    {
        $subjectId = $this->resolveSubjectId();
        $rubric = $subjectId ? $this->resolveRubric($subjectId) : null;

        if (! $rubric?->is_active) {
            $this->fieldStatus[$studentId] = 'error';

            return;
        }

        $value = $this->percentages[$studentId] ?? null;

        if ($value === null || $value === '') {
            return;
        }

        $maximum = (float) $rubric->percentage;
        if (! is_numeric($value) || $value < 0 || $value > $maximum || (float) $value !== round((float) $value, 2)) {
            $this->fieldStatus[$studentId] = 'error';

            Notification::make()
                ->danger()
                ->title('Valor inválido')
                ->body("Ingresa un valor entre 0 y {$maximum}, con hasta dos decimales.")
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
                    'grade' => $rubric->gradeForContribution((float) $value),
                    'grade_date' => now(),
                ]
            );

            $this->fieldStatus[$studentId] = 'saved';
        } catch (\Exception) {
            $this->fieldStatus[$studentId] = 'error';
        }
    }

    // ── Save the whole roster at once ───────────────────────────
    public function saveAll(): void
    {
        if (empty($this->students)) {
            Notification::make()
                ->warning()
                ->title('Nada que guardar')
                ->body('Selecciona Asignatura, Sección y Periodo primero.')
                ->send();

            return;
        }

        $saved = 0;
        $errors = 0;

        foreach ($this->students as $student) {
            $sid = $student['id'];
            $value = $this->percentages[$sid] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $this->saveField($sid);

            if (($this->fieldStatus[$sid] ?? null) === 'error') {
                $errors++;
            } else {
                $saved++;
            }
        }

        if ($saved === 0 && $errors === 0) {
            Notification::make()
                ->warning()
                ->title('Nada que guardar')
                ->body('Ingresa al menos un porcentaje antes de guardar.')
                ->send();

            return;
        }

        if ($errors === 0) {
            Notification::make()
                ->success()
                ->title('Evaluación guardada')
                ->body("Se guardaron {$saved} registro(s) correctamente.")
                ->send();
        } else {
            Notification::make()
                ->danger()
                ->title('Guardado con errores')
                ->body("{$saved} guardado(s), {$errors} con error.")
                ->send();
        }
    }

    public function getFieldClass(int $studentId): string
    {
        return match ($this->fieldStatus[$studentId] ?? 'new') {
            'db' => 'f-db',
            'modified' => 'f-modified',
            'saved' => 'f-saved',
            'error' => 'f-error',
            default => 'f-new',
        };
    }
}
