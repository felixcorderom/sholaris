<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use App\Support\PassingGrade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    protected $fillable = [
        'school_id',
        'student_id',
        'subject_id',
        'teacher_id',
        'rubric_id',
        'semester_id',
        'grade',
        'period',
        'grade_date',
        'comments',
    ];

    protected $casts = [
        'grade' => 'decimal:2',
        'grade_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Grade $grade): void {
            if ($grade->rubric?->is_active === false) {
                throw new BusinessRuleException('El componente de calificación está desactivado.');
            }
        });

        static::saving(function (Grade $grade) {
            if ($grade->grade < 0 || $grade->grade > 100) {
                throw new BusinessRuleException('La calificación debe estar entre 0 y 100.');
            }

            $student = Student::find($grade->student_id);
            $subject = Subject::find($grade->subject_id);
            $rubric = EvaluationRubric::find($grade->rubric_id);
            $semester = Semester::find($grade->semester_id);

            $valid = $student && $subject && $rubric && $semester
                && $student->school_id === $grade->school_id
                && $subject->school_id === $grade->school_id
                && $semester->school_id === $grade->school_id
                && $student->course_id === $subject->course_id
                && $rubric->course_id === $subject->course_id
                && $rubric->semester_id === $grade->semester_id
                && $rubric->subject_id === $grade->subject_id
                && $subject->teacher_id === $grade->teacher_id;

            if (! $valid) {
                throw new BusinessRuleException('La calificación contiene relaciones incompatibles.');
            }

            if (! $rubric->is_active) {
                throw new BusinessRuleException('El componente de calificación está desactivado.');
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function rubric(): BelongsTo
    {
        return $this->belongsTo(EvaluationRubric::class, 'rubric_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function getGradeStatusAttribute(): string
    {
        return $this->isPassing() ? 'Aprobado' : 'Reprobado';
    }

    /** Against the school's passing grade (Configuración del Centro). */
    public function isPassing(): bool
    {
        return app(PassingGrade::class)->isPassing((float) $this->grade, $this->school_id);
    }
}
