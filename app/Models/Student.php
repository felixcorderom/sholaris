<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id',
        'first_name',
        'last_name',
        'id_number',
        'is_foreign',
        'country_of_origin',
        'date_of_birth',
        'parent_name',
        'parent_contact',
        'course_id',
        'group',
        'specialty',
    ];

    protected $casts = [
        'is_foreign' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Student $student) {
            if ($student->course_id && ! Course::whereKey($student->course_id)->where('school_id', $student->school_id)->exists()) {
                throw new BusinessRuleException('La sección del estudiante debe pertenecer al mismo centro.');
            }

            if (! $student->is_foreign && $student->id_number && ! preg_match('/^\d{9}$/', $student->id_number)) {
                throw new BusinessRuleException('La identificación de un estudiante costarricense debe tener exactamente 9 dígitos.');
            }

            if ($student->is_foreign && ! $student->country_of_origin) {
                throw new BusinessRuleException('Debe indicar el país de procedencia de un estudiante extranjero.');
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function getFullNameAttribute(): string
    {
        return $this->first_name.' '.$this->last_name;
    }
}
