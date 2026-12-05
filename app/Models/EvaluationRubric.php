<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationRubric extends Model
{
    public const ATTENDANCE_NAME = 'Asistencia';

    /**
     * Components whose grade is calculated from the scores entered in the
     * Registro de Tareas / Pruebas / Proyectos pages (RegistroEvaluaciones).
     * Their Grade rows are owned by that calculation, so they can't be
     * created, edited or deleted by hand.
     */
    public const CALCULATED_NAMES = ['Tareas', 'Pruebas', 'Proyectos'];

    protected $fillable = [
        'course_id',
        'semester_id',
        'subject_id',
        'name',
        'percentage',
        'passing_grade',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'course_id' => 'integer',
        'semester_id' => 'integer',
        'subject_id' => 'integer',
        'percentage' => 'decimal:2',
        'passing_grade' => 'decimal:2',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (EvaluationRubric $rubric) {
            if ($rubric->percentage <= 0 || $rubric->percentage > 100) {
                throw new BusinessRuleException('El porcentaje de una rúbrica debe estar entre 0 y 100.');
            }

            $courseSchoolId = Course::whereKey($rubric->course_id)->value('school_id');
            $semesterSchoolId = Semester::whereKey($rubric->semester_id)->value('school_id');
            $subject = Subject::find($rubric->subject_id);

            if (! $courseSchoolId || $courseSchoolId !== $semesterSchoolId) {
                throw new BusinessRuleException('La sección y el semestre de la rúbrica deben pertenecer al mismo centro.');
            }

            if (! $subject || $subject->school_id !== $courseSchoolId || $subject->course_id !== $rubric->course_id) {
                throw new BusinessRuleException('La materia de la rúbrica debe pertenecer a la misma sección y centro.');
            }
        });
    }

    public function isCalculated(): bool
    {
        return in_array($this->name, self::CALCULATED_NAMES, true);
    }

    public function contributionForGrade(float $grade): float
    {
        return round($grade * (float) $this->percentage / 100, 2);
    }

    public function gradeForContribution(float $contribution): float
    {
        return round($contribution / (float) $this->percentage * 100, 2);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
