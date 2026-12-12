<?php

namespace App\Support;

use App\Models\SchoolSettings;

/**
 * The school's passing grade, set by its admin in Configuración del Centro.
 * Bound as a scoped service (AppServiceProvider), so each request or queued
 * job reads it at most once per school and never sees a stale value.
 */
class PassingGrade
{
    public const DEFAULT = 70.0;

    /** @var array<int, float> */
    private array $bySchool = [];

    public function forSchool(?int $schoolId): float
    {
        if (! $schoolId) {
            return self::DEFAULT;
        }

        return $this->bySchool[$schoolId] ??= (float) (
            SchoolSettings::where('school_id', $schoolId)->value('passing_grade') ?? self::DEFAULT
        );
    }

    public function isPassing(float $grade, ?int $schoolId): bool
    {
        return $grade >= $this->forSchool($schoolId);
    }

    public function forget(?int $schoolId = null): void
    {
        if ($schoolId === null) {
            $this->bySchool = [];

            return;
        }

        unset($this->bySchool[$schoolId]);
    }
}
