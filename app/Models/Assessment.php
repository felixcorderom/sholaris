<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    protected $fillable = [
        'school_id',
        'teacher_id',
        'course_id',
        'subject_id',
        'semester_id',
        'rubric_id',
        'name',
        'max_points',
        'weight_percentage',
        'sort_order',
    ];

    protected $casts = [
        'max_points' => 'decimal:2',
        'weight_percentage' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Assessment $assessment) {
            if ($assessment->max_points <= 0) {
                throw new BusinessRuleException('El puntaje máximo de la prueba debe ser mayor a 0.');
            }

            if ($assessment->weight_percentage <= 0 || $assessment->weight_percentage > 100) {
                throw new BusinessRuleException('El porcentaje de la prueba debe estar entre 0 y 100.');
            }

            $courseSchoolId = Course::whereKey($assessment->course_id)->value('school_id');
            $semesterSchoolId = Semester::whereKey($assessment->semester_id)->value('school_id');
            $subject = Subject::find($assessment->subject_id);

            if (! $courseSchoolId || $courseSchoolId !== $semesterSchoolId) {
                throw new BusinessRuleException('La sección y el semestre de la prueba deben pertenecer al mismo centro.');
            }

            if (! $subject || $subject->school_id !== $courseSchoolId || $subject->course_id !== $assessment->course_id) {
                throw new BusinessRuleException('La materia de la prueba debe pertenecer a la misma sección y centro.');
            }

            $rubric = EvaluationRubric::find($assessment->rubric_id);

            if (! $rubric || $rubric->course_id !== $assessment->course_id || $rubric->subject_id !== $assessment->subject_id || $rubric->semester_id !== $assessment->semester_id) {
                throw new BusinessRuleException('El componente de la prueba debe pertenecer a la misma materia, sección y periodo.');
            }

            self::guardWeightTotal($assessment);
        });
    }

    /**
     * The weights of a component's assessments can't add up to more than 100 %:
     * the extra used to be cut off silently when the grade was calculated.
     * A save that doesn't raise the total is still allowed, so a component
     * that is already over 100 % can be fixed one assessment at a time.
     */
    private static function guardWeightTotal(Assessment $assessment): void
    {
        $others = (float) self::where('rubric_id', $assessment->rubric_id)
            ->when($assessment->exists, fn ($query) => $query->whereKeyNot($assessment->getKey()))
            ->sum('weight_percentage');

        $newTotal = round($others + (float) $assessment->weight_percentage, 2);
        $oldTotal = round($others + ($assessment->exists ? (float) $assessment->getOriginal('weight_percentage') : 0), 2);

        if ($newTotal > 100 && $newTotal > $oldTotal) {
            $available = max(0, round(100 - $others, 2));

            throw new BusinessRuleException(
                'Los porcentajes de las evaluaciones de este componente sumarían '
                .self::formatPercentage($newTotal).' %. El máximo es 100 %; '
                .'el porcentaje disponible es '.self::formatPercentage($available).' %.'
            );
        }
    }

    private static function formatPercentage(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function rubric(): BelongsTo
    {
        return $this->belongsTo(EvaluationRubric::class, 'rubric_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }
}
