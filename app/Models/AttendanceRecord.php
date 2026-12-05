<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    protected $fillable = [
        'school_id', 'teacher_id', 'subject_id', 'course_id',
        'student_id', 'semester_id', 'date', 'lessons',
        'ausencia_injustificada', 'ausencia_justificada',
        'tardia_injustificada',   'tardia_justificada',
        'escape', 'comments',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'lessons' => 'integer',
        'ausencia_injustificada' => 'integer',
        'ausencia_justificada' => 'integer',
        'tardia_injustificada' => 'integer',
        'tardia_justificada' => 'integer',
        'escape' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (AttendanceRecord $record) {
            $student = $record->relationForSave($record->student());
            $subject = $record->relationForSave($record->subject());

            $valid = $student && $subject
                && $student->school_id === $record->school_id
                && $subject->school_id === $record->school_id
                && $student->course_id === $record->course_id
                && $subject->course_id === $record->course_id
                && $subject->teacher_id === $record->teacher_id;

            if (! $valid) {
                throw new BusinessRuleException('El registro de asistencia contiene relaciones incompatibles.');
            }

            // Without a semester the record is invisible in the attendance report
            // and its tardies would be summed over the student's whole history.
            if (! $record->semester_id) {
                throw new BusinessRuleException('Selecciona el semestre de la asistencia. Si no aparece ninguno, pide al administrador que active el semestre actual.');
            }

            $semester = $record->relationForSave($record->semester());
            if (! $semester || $semester->school_id !== $record->school_id) {
                throw new BusinessRuleException('El semestre de asistencia debe pertenecer al mismo centro.');
            }

            $date = $record->date?->copy()->startOfDay();

            if (! $date || $date->isAfter(today())) {
                throw new BusinessRuleException('No se puede registrar asistencia en una fecha futura.');
            }

            if ($date->lt($semester->start_date->copy()->startOfDay()) || $date->gt($semester->end_date->copy()->startOfDay())) {
                throw new BusinessRuleException(
                    "La fecha debe estar dentro del {$semester->name} ("
                    .$semester->start_date->format('d/m/Y').' – '.$semester->end_date->format('d/m/Y').').'
                );
            }

            if (($record->ausencia_injustificada + $record->ausencia_justificada + $record->escape) > $record->lessons) {
                throw new BusinessRuleException('Las ausencias y escapes no pueden superar las lecciones del día.');
            }
        });
    }

    private function relationForSave(BelongsTo $relation): ?Model
    {
        $name = $relation->getRelationName();
        $loaded = $this->relationLoaded($name) ? $this->getRelation($name) : null;

        return $loaded?->getKey() === $this->getAttribute($relation->getForeignKeyName())
            ? $loaded
            : $relation->first();
    }

    // ── Relationships ──────────────────────────────────────────

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    // ── Business logic ─────────────────────────────────────────

    /** Lecciones presentes efectivas */
    public function getPresente(): int
    {
        return max(0, $this->lessons
            - $this->ausencia_injustificada
            - $this->escape);
    }

    /**
     * Tardías injustificadas netas acumuladas del estudiante en este semestre/materia.
     * Cada 3 netas generan 1 ausencia injustificada.
     */
    public static function getNetTardiasInjustificadas(int $studentId, int $subjectId, ?int $semesterId): int
    {
        // Tardies are counted per semester; without one there is nothing to add up.
        if (! $semesterId) {
            return 0;
        }

        $records = self::where('student_id', $studentId)
            ->where('subject_id', $subjectId)
            ->when(app(CurrentSchool::class)->id(), fn ($q, $schoolId) => $q->where('school_id', $schoolId))
            ->where('semester_id', $semesterId)
            ->get(['tardia_injustificada', 'tardia_justificada']);

        $totalTI = $records->sum('tardia_injustificada');
        $totalTJ = $records->sum('tardia_justificada');

        return max(0, $totalTI - $totalTJ);
    }

    /** Ausencias injustificadas generadas por acumulación de tardías (cada 3 TI netas = 1 AI) */
    public static function getAusenciasGeneradasPorTardias(int $studentId, int $subjectId, ?int $semesterId): int
    {
        return (int) floor(self::getNetTardiasInjustificadas($studentId, $subjectId, $semesterId) / 3);
    }

    /**
     * Tardías injustificadas netas acumuladas para varios estudiantes a la vez (evita N+1).
     *
     * @param  array<int>  $studentIds
     * @return array<int, int> [studentId => netTardias]
     */
    public static function getNetTardiasInjustificadasBatch(array $studentIds, int $subjectId, ?int $semesterId): array
    {
        if (empty($studentIds) || ! $semesterId) {
            return [];
        }

        return self::whereIn('student_id', $studentIds)
            ->where('subject_id', $subjectId)
            ->when(app(CurrentSchool::class)->id(), fn ($q, $schoolId) => $q->where('school_id', $schoolId))
            ->where('semester_id', $semesterId)
            ->selectRaw('student_id, SUM(tardia_injustificada) as total_ti, SUM(tardia_justificada) as total_tj')
            ->groupBy('student_id')
            ->get()
            ->mapWithKeys(fn ($row) => [
                $row->student_id => max(0, $row->total_ti - $row->total_tj),
            ])
            ->toArray();
    }
}
