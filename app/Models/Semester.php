<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    protected $fillable = [
        'school_id',
        'academic_year_id',
        'name',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Semester $semester) {
            if ($semester->start_date && $semester->end_date && $semester->end_date->lt($semester->start_date)) {
                throw new BusinessRuleException('La fecha final del semestre debe ser posterior a la fecha inicial.');
            }

            if ($semester->is_active && $semester->school_id) {
                static::where('school_id', $semester->school_id)
                    ->whereKeyNot($semester->getKey())
                    ->update(['is_active' => false]);
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function rubrics(): HasMany
    {
        return $this->hasMany(EvaluationRubric::class);
    }
}
