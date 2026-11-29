<?php

namespace App\Models;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id',
        'name',
        'grade',
        'number',
        'advisor_id',
        'description',
    ];

    protected $appends = ['display_name'];

    protected static function booted(): void
    {
        static::saving(function (Course $course) {
            if ($course->grade && $course->number) {
                $course->name = $course->grade.' '.$course->number;
            }

            if ($course->advisor_id) {
                $advisor = User::find($course->advisor_id);
                $belongsToSchool = $advisor
                    && ($advisor->school_id === $course->school_id
                        || $advisor->schools()->whereKey($course->school_id)->exists());

                if (! $belongsToSchool || ! $advisor->isTeacher()) {
                    throw new BusinessRuleException('El profesor guía debe pertenecer al mismo centro.');
                }
            }
        });
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name;
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function advisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advisor_id');
    }

    /**
     * Users enrolled as teachers in this course (via pivot role column).
     */
    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_user')
            ->wherePivot('role', 'teacher');
    }

    /**
     * Users enrolled as students in this course (via pivot role column).
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_user');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }
}
