<?php

namespace App\Observers;

use App\Models\Grade;
use App\Support\LowGradeAlert;
use App\Support\StatsCache;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Runs after the surrounding transaction commits, so a rolled-back grade
 * never busts the stats cache or alerts anybody.
 */
class GradeObserver implements ShouldHandleEventsAfterCommit
{
    public function saved(Grade $grade): void
    {
        StatsCache::bustSchool($grade->school_id);

        // A grade save must never fail because of a notification side-effect.
        // Its own transaction (a savepoint when nested) keeps a failed query
        // from aborting an outer Postgres transaction.
        try {
            DB::transaction(fn () => app(LowGradeAlert::class)->checkAfter($grade));
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function deleted(Grade $grade): void
    {
        StatsCache::bustSchool($grade->school_id);
    }
}
