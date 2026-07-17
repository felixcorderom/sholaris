<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    protected $fillable = [
        'school_id',
        'title',
        'description',
        'event_date',
        'event_time',
        'type',
    ];

    protected $casts = [
        'event_date' => 'date',
        'event_time' => 'datetime:H:i',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function getFormattedDateAttribute(): string
    {
        return $this->event_date->format('d/m/Y');
    }

    public function getFormattedTimeAttribute(): ?string
    {
        return $this->event_time?->format('H:i');
    }

    public function isToday(): bool
    {
        return $this->event_date->isToday();
    }

    public function isPast(): bool
    {
        return $this->event_date->isPast();
    }
}
