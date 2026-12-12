<?php

namespace App\Models;

use App\Support\PassingGrade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SchoolSettings extends Model
{
    protected $fillable = [
        'school_id',
        'name',
        'logo_path',
        'regional_direction',
        'province',
        'canton',
        'district',
        'address',
        'director_name',
        'assistant_director_name',
        'phone',
        'email',
        'passing_grade',
    ];

    protected $casts = [
        'passing_grade' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saved(fn (SchoolSettings $settings) => app(PassingGrade::class)->forget($settings->school_id));
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if ($this->logo_path) {
            return Storage::url($this->logo_path);
        }

        return null;
    }
}
