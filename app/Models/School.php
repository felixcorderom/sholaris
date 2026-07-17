<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class School extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'regional_direction',
        'province',
        'canton',
        'district',
        'address',
        'director_name',
        'assistant_director_name',
        'phone',
        'email',
        'logo_path',
    ];

    public function settings(): HasOne
    {
        return $this->hasOne(SchoolSettings::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'school_user')
            ->whereHas('roles', fn ($q) => $q->where('name', 'teacher'))
            ->withTimestamps();
    }
}
