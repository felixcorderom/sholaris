<?php

namespace App\Filament\Teacher\Pages;

use App\Exceptions\BusinessRuleException;
use App\Models\AttendanceRecord;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Support\CurrentSchool;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TakeAttendance extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Registro Asistencia Diaria';

    protected static ?string $navigationGroup = 'Asistencia';

    protected static ?string $title = 'Registro Asistencia Diaria';

    protected static ?int $navigationSort = 20;

    protected static string $view = 'filament.teacher.pages.take-attendance';

    // ── Filters ────────────────────────────────────────────────
    public ?int $subjectId = null;

    public ?int $courseId = null;

    public string $date = '';

    public ?int $semesterId = null;

    public ?int $lessons = null;

    // ── Table data ─────────────────────────────────────────────
    public array $students = [];

    public array $records = [];

    public array $fieldStatus = [];  // [studentId][field] => 'db'|'new'|'modified'|'saved'|'error'

    public array $rowErrors = [];

    public array $netTardias = [];  // [studentId] => tardías injustificadas acumuladas en el semestre

    // ── Select options ─────────────────────────────────────────
    public array $subjectOptions = [];

    public array $semesterOptions = [];

    public string $courseName = '';

    // ── Mount ──────────────────────────────────────────────────
    public function mount(): void
    {
        $teacher = Auth::user();
        $schoolId = app(CurrentSchool::class)->id();

        $this->subjectOptions = Subject::where('teacher_id', $teacher->id)
            ->where('school_id', $schoolId)
            ->with('course')
            ->get()
            ->mapWithKeys(fn ($s) => [
                $s->id => $s->name.($s->course ? ' — '.$s->course->name : ''),
            ])
            ->toArray();

        $this->semesterOptions = Semester::when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->orderByDesc('start_date')
            ->pluck('name', 'id')
            ->toArray();

        $this->date = today()->toDateString();
        $this->semesterId = $this->semesterForDate($this->date)
            ?? Semester::when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                ->where('is_active', true)
                ->value('id');
    }

    /** The school's semester whose dates include $date, if any. */
    private function semesterForDate(string $date): ?int
    {
        return Semester::where('school_id', app(CurrentSchool::class)->id())
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->orderByDesc('is_active')
            ->value('id');
    }

    // ── Livewire hooks ─────────────────────────────────────────
    // ── Lifecycle: mark field modified in real-time ────────────
    public function updatedRecords(mixed $value, string $key): void
    {
        // key format: "studentId.fieldName"
        $parts = explode('.', $key, 2);
        if (count($parts) === 2) {
            $sid = (int) $parts[0];
            $field = $parts[1];
            if (isset($this->fieldStatus[$sid][$field])) {
                $this->fieldStatus[$sid][$field] = 'modified';
            }
        }
    }

    public function updatedSubjectId(?int $value): void
    {
        if (! $value) {
            $this->courseId = null;
            $this->courseName = '';
            $this->students = [];
            $this->records = [];

            return;
        }

        $subject = Subject::with('course')
            ->where('teacher_id', Auth::id())
            ->where('school_id', app(CurrentSchool::class)->id())
            ->find($value);

        if (! $subject) {
            abort(403);
        }

        $this->courseId = $subject?->course_id;
        $this->courseName = $subject?->course?->name ?? '';
        $this->loadAttendance();
    }

    public function updatedDate(): void
    {
        // Follow the date: a record must fall inside its semester (AttendanceRecord).
        if ($this->date && ($semesterId = $this->semesterForDate($this->date))) {
            $this->semesterId = $semesterId;
        }

        if ($this->subjectId) {
            $this->loadAttendance();
        }
    }

    public function updatedSemesterId(): void
    {
        if ($this->subjectId) {
            $this->loadAttendance();
        }
    }

    public function updatedLessons(): void
    {
        if (! $this->subjectId || ! $this->courseId || ! $this->date || ! $this->lessons) {
            return;
        }

        $schoolId = app(CurrentSchool::class)->requireId();
        $records = $this->savedRecordsForDay($schoolId);

        try {
            $this->validateLessonCount();
            DB::transaction(function () use ($schoolId, $records): void {
                $this->lockSubject($schoolId);
                foreach ($records->orderBy('id')->get() as $record) {
                    if ($record->lessons !== $this->lessons) {
                        $record->update(['lessons' => $this->lessons]);
                    }
                }
            }, 3);
        } catch (DomainException $e) {
            $this->lessons = $records->value('lessons');
            Notification::make()->danger()->title('No se cambió la cantidad de lecciones')->body($e->getMessage())->send();
        }
    }

    private function lockSubject(int $schoolId): Subject
    {
        $subject = Subject::whereKey($this->subjectId)
            ->where('course_id', $this->courseId)
            ->where('teacher_id', Auth::id())
            ->where('school_id', $schoolId)
            ->lockForUpdate()
            ->first();

        abort_unless($subject, 403);

        return $subject;
    }

    private function savedRecordsForDay(?int $schoolId): Builder
    {
        return AttendanceRecord::where('subject_id', $this->subjectId)
            ->where('teacher_id', Auth::id())
            ->where('school_id', $schoolId)
            ->where('date', $this->date);
    }

    private function validateLessonCount(): void
    {
        if ($this->lessons < 1 || $this->lessons > 12) {
            throw new BusinessRuleException('Selecciona entre 1 y 12 lecciones.');
        }
    }

    // ── Data loading ───────────────────────────────────────────
    public function loadAttendance(): void
    {
        $this->students = [];
        $this->records = [];
        $this->fieldStatus = [];
        $this->rowErrors = [];
        $this->netTardias = [];
        $this->lessons = null;

        if (! $this->subjectId || ! $this->courseId || ! $this->date) {
            return;
        }

        $students = Student::where('course_id', $this->courseId)
            ->where('school_id', app(CurrentSchool::class)->id())
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $existing = $this->savedRecordsForDay(app(CurrentSchool::class)->id())->get()->keyBy('student_id');

        $this->netTardias = AttendanceRecord::getNetTardiasInjustificadasBatch(
            $students->pluck('id')->all(), $this->subjectId, $this->semesterId
        );

        foreach ($students as $student) {
            $rec = $existing->get($student->id);

            if ($rec) {
                $this->lessons = $rec->lessons;
            }

            $this->students[] = [
                'id' => $student->id,
                'name' => $student->last_name.', '.$student->first_name,
            ];

            $this->records[$student->id] = [
                'ausencia_injustificada' => $rec?->ausencia_injustificada ?? 0,
                'ausencia_justificada' => $rec?->ausencia_justificada ?? 0,
                'tardia_injustificada' => $rec?->tardia_injustificada ?? 0,
                'tardia_justificada' => $rec?->tardia_justificada ?? 0,
                'escape' => $rec?->escape ?? 0,
                'comments' => $rec?->comments ?? '',
            ];

            $initialStatus = $rec ? 'db' : 'new';
            $this->fieldStatus[$student->id] = array_fill_keys(
                ['ausencia_injustificada', 'ausencia_justificada', 'tardia_injustificada', 'tardia_justificada', 'escape', 'comments'],
                $initialStatus
            );
        }
    }

    public function saveField(int $studentId): bool
    {
        if (! $this->subjectId || ! $this->courseId || ! $this->date || ! isset($this->records[$studentId])) {
            return false;
        }

        return $this->saveRows([$studentId]) === 1;
    }

    /** @param array<int, int> $studentIds */
    private function saveRows(array $studentIds): int
    {
        try {
            $this->validateLessonCount();
            $schoolId = app(CurrentSchool::class)->requireId();

            [$saved, $errors, $netTardias] = DB::transaction(function () use ($schoolId, $studentIds): array {
                $subject = $this->lockSubject($schoolId);
                $currentLessons = $this->savedRecordsForDay($schoolId)->orderBy('id')->value('lessons');

                if ($currentLessons !== null && $currentLessons !== $this->lessons) {
                    throw new BusinessRuleException('La cantidad de lecciones cambió. Vuelve a seleccionar la fecha para actualizar la lista.');
                }

                $semester = $this->semesterId
                    ? Semester::whereKey($this->semesterId)->where('school_id', $schoolId)->sharedLock()->first()
                    : null;

                if ($this->semesterId && ! $semester) {
                    throw new BusinessRuleException('El semestre de asistencia debe pertenecer al mismo centro.');
                }

                $students = Student::whereKey($studentIds)
                    ->where('course_id', $subject->course_id)
                    ->where('school_id', $schoolId)
                    ->orderBy('id')
                    ->sharedLock()
                    ->get()
                    ->keyBy('id');

                $existing = AttendanceRecord::where('subject_id', $subject->id)
                    ->where('date', $this->date)
                    ->whereIn('student_id', $students->keys())
                    ->get()
                    ->keyBy('student_id');

                $saved = [];
                $errors = [];
                foreach ($studentIds as $studentId) {
                    $student = $students->get($studentId);
                    $data = $this->records[$studentId] ?? null;

                    if (! $student || ! is_array($data)) {
                        $errors[$studentId] = 'El estudiante ya no está disponible en esta lista. Vuelve a cargarla.';

                        continue;
                    }

                    $record = $existing->get($studentId) ?? new AttendanceRecord;
                    $record->fill([
                        'student_id' => $studentId,
                        'subject_id' => $subject->id,
                        'date' => $this->date,
                        'course_id' => $subject->course_id,
                        'school_id' => $schoolId,
                        'teacher_id' => $subject->teacher_id,
                        'semester_id' => $this->semesterId,
                        'lessons' => $this->lessons,
                        'ausencia_injustificada' => max(0, (int) ($data['ausencia_injustificada'] ?? 0)),
                        'ausencia_justificada' => max(0, (int) ($data['ausencia_justificada'] ?? 0)),
                        'tardia_injustificada' => max(0, (int) ($data['tardia_injustificada'] ?? 0)),
                        'tardia_justificada' => max(0, (int) ($data['tardia_justificada'] ?? 0)),
                        'escape' => max(0, (int) ($data['escape'] ?? 0)),
                        'comments' => $data['comments'] ?? null,
                    ]);
                    $record->setRelation('student', $student);
                    $record->setRelation('subject', $subject);
                    $record->setRelation('semester', $semester);

                    try {
                        $record->save();
                        $saved[] = $studentId;
                    } catch (DomainException $e) {
                        $errors[$studentId] = $e->getMessage();
                    }
                }

                $netTardias = AttendanceRecord::getNetTardiasInjustificadasBatch($saved, $subject->id, $this->semesterId);

                return [$saved, $errors, $netTardias];
            }, 3);
        } catch (\Exception $e) {
            report_if(! $e instanceof DomainException, $e);
            $saved = [];
            $netTardias = [];
            $message = $e instanceof DomainException ? $e->getMessage() : 'No se pudo guardar este registro.';
            $errors = array_fill_keys($studentIds, $message);
        }

        foreach ($saved as $studentId) {
            $this->netTardias[$studentId] = $netTardias[$studentId] ?? 0;
            $this->setAllFieldStatus($studentId, 'saved');
            unset($this->rowErrors[$studentId]);
        }

        foreach ($errors as $studentId => $message) {
            $this->setAllFieldStatus($studentId, 'error');
            $this->rowErrors[$studentId] = $message;
        }

        return count($saved);
    }

    // ── Helpers ────────────────────────────────────────────────
    public function getPresente(int $studentId): int
    {
        if (! $this->lessons || ! isset($this->records[$studentId])) {
            return 0;
        }

        $d = $this->records[$studentId];

        return AttendanceRecord::presentLessons(
            $this->lessons,
            (int) ($d['ausencia_injustificada'] ?? 0),
            (int) ($d['ausencia_justificada'] ?? 0),
            (int) ($d['escape'] ?? 0),
        );
    }

    private function setAllFieldStatus(int $studentId, string $status): void
    {
        foreach (array_keys($this->fieldStatus[$studentId] ?? []) as $field) {
            $this->fieldStatus[$studentId][$field] = $status;
        }
    }

    /** CSS class for a single cell based on its save status */
    public function getFieldClass(int $studentId, string $field): string
    {
        return match ($this->fieldStatus[$studentId][$field] ?? 'new') {
            'db' => 'f-db',
            'modified' => 'f-modified',
            'saved' => 'f-saved',
            'error' => 'f-error',
            default => 'f-new',
        };
    }

    /** Tardías injustificadas acumuladas en el semestre (las justificadas no restan) */
    public function getNetTardias(int $studentId): int
    {
        return $this->netTardias[$studentId] ?? 0;
    }

    /** Ausencias generadas por tardías (cada 3 TI = 1 AI) */
    public function getAusenciasGeneradas(int $studentId): int
    {
        return AttendanceRecord::absencesFromTardies($this->getNetTardias($studentId));
    }

    /** Guarda todos los estudiantes de la lista de una vez */
    public function saveAll(): void
    {
        if (empty($this->students) || ! $this->subjectId || ! $this->date) {
            Notification::make()
                ->title('Nada que guardar')
                ->body('Selecciona una materia y fecha primero.')
                ->warning()
                ->send();

            return;
        }

        if (! $this->lessons) {
            Notification::make()
                ->title('Selecciona la cantidad de lecciones')
                ->body('Debes indicar cuántas lecciones tuvo el día antes de guardar asistencia.')
                ->warning()
                ->send();

            return;
        }

        $saved = $this->saveRows(array_column($this->students, 'id'));
        $errors = count($this->students) - $saved;

        if ($errors === 0) {
            Notification::make()
                ->title('Asistencia guardada')
                ->body("Registros guardados: {$saved}.")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Guardado con errores')
                ->body("Registros guardados: {$saved}. Registros con error: {$errors}. Corrige las filas marcadas y vuelve a guardar.")
                ->danger()
                ->send();
        }
    }
}
