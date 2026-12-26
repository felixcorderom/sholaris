<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Single place that knows how the dashboard stat widgets (StatsOverview,
 * TeacherStatsOverview) build their cache keys, so every model that feeds
 * those counts invalidates them the same way. Widgets cache for 5 minutes;
 * without this, edits/deletes to students, courses, subjects, teachers or
 * grades keep showing stale counts until the cache expires on its own.
 *
 * Every key carries a per-school version. Busting a school writes a new
 * version (one cache write, no queries) instead of deleting one key per
 * teacher; the old entries are never read again and expire on their own.
 */
class StatsCache
{
    public static function adminKey(?int $schoolId): string
    {
        return 'stats_overview_'.($schoolId ?? 'global').'_'.self::version($schoolId);
    }

    public static function teacherKey(int $teacherId, ?int $schoolId): string
    {
        return 'teacher_stats_'.$teacherId.'_'.($schoolId ?? 'global').'_'.self::version($schoolId);
    }

    public static function bustSchool(?int $schoolId): void
    {
        Cache::forever(self::versionKey($schoolId), Str::random(12));

        // The super-admin overview without a school counts every school.
        if ($schoolId) {
            Cache::forever(self::versionKey(null), Str::random(12));
        }
    }

    private static function version(?int $schoolId): string
    {
        return Cache::rememberForever(self::versionKey($schoolId), fn () => Str::random(12));
    }

    private static function versionKey(?int $schoolId): string
    {
        return 'stats_v_'.($schoolId ?? 'global');
    }
}
