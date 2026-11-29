<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentScore extends Model
{
    protected $fillable = [
        'assessment_id',
        'student_id',
        'points',
    ];

    protected $casts = [
        'points' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (AssessmentScore $score) {
            $assessment = Assessment::find($score->assessment_id);
            $student = Student::find($score->student_id);

            if (! $assessment || ! $student || $student->course_id !== $assessment->course_id || $student->school_id !== $assessment->school_id) {
                throw new BusinessRuleException('El puntaje debe pertenecer a un estudiante de la misma sección que la prueba.');
            }

            if ($score->points !== null && ($score->points < 0 || $score->points > $assessment->max_points)) {
                throw new BusinessRuleException('El puntaje debe estar entre 0 y el puntaje máximo de la prueba.');
            }
        });
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
