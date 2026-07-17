<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Single place that knows how the dashboard stat widgets (StatsOverview,
 * TeacherStatsOverview) build their cache keys, so every model that feeds
 * those counts invalidates them the same way. Widgets cache for 5 minutes;
 * without this, edits/deletes to students, courses, subjects, teachers or
 * grades keep showing stale counts until the cache expires on its own.
 */
class StatsCache
{
    public static function bustSchool(?int $schoolId): void
    {
        Cache::forget('stats_overview_'.($schoolId ?? 'global'));

        if (! $schoolId) {
            return;
        }

        $pivotIds = DB::table('school_user')->where('school_id', $schoolId)->pluck('user_id');

        // Plain whereHas (rather than Spatie's role() scope) so this never
        // throws if the 'teacher' role hasn't been created yet — a cache
        // side-effect must not be able to break the triggering save/delete.
        User::whereHas('roles', fn ($q) => $q->where('name', 'teacher'))
            ->where(fn ($q) => $q->where('school_id', $schoolId)->orWhereIn('id', $pivotIds))
            ->pluck('id')
            ->each(fn ($teacherId) => Cache::forget('teacher_stats_'.$teacherId.'_'.$schoolId));
    }
}
