<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subject extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'school_id',
        'course_id',
        'name',
        'teacher_id',
        'lessons',
    ];

    protected $casts = [
        'lessons' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Subject $subject) {
            if ($subject->course_id && ! Course::whereKey($subject->course_id)->where('school_id', $subject->school_id)->exists()) {
                throw new BusinessRuleException('La sección de la materia debe pertenecer al mismo centro.');
            }

            if ($subject->teacher_id) {
                $teacher = User::find($subject->teacher_id);
                $belongsToSchool = $teacher
                    && ($teacher->school_id === $subject->school_id
                        || $teacher->schools()->whereKey($subject->school_id)->exists());

                if (! $belongsToSchool || ! $teacher->isTeacher()) {
                    throw new BusinessRuleException('El docente de la materia debe pertenecer al mismo centro.');
                }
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

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }
}
