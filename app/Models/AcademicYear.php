<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $fillable = [
        'school_id',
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
        static::saving(function (AcademicYear $academicYear) {
            if ($academicYear->start_date && $academicYear->end_date && $academicYear->end_date->lt($academicYear->start_date)) {
                throw new BusinessRuleException('La fecha final del curso lectivo debe ser posterior a la fecha inicial.');
            }

            if ($academicYear->is_active && $academicYear->school_id) {
                static::where('school_id', $academicYear->school_id)
                    ->whereKeyNot($academicYear->getKey())
                    ->update(['is_active' => false]);
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }
}
