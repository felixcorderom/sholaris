<?php

namespace App\Observers;

use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\StatsCache;

class UserObserver
{
    public function creating(User $user): void
    {
        if (empty($user->school_id)) {
            $user->school_id = app(CurrentSchool::class)->id();
        }
    }

    public function saved(User $user): void
    {
        StatsCache::bustSchool($user->school_id);
    }

    public function deleted(User $user): void
    {
        StatsCache::bustSchool($user->school_id);
    }
}
