<?php

namespace App\Observers;

use App\Models\Course;
use App\Support\StatsCache;

class CourseObserver
{
    public function saved(Course $course): void
    {
        StatsCache::bustSchool($course->school_id);
    }

    public function deleted(Course $course): void
    {
        StatsCache::bustSchool($course->school_id);
    }

    public function restored(Course $course): void
    {
        StatsCache::bustSchool($course->school_id);
    }
}
