<?php

namespace App\Observers;

use App\Models\Student;
use App\Support\StatsCache;

class StudentObserver
{
    public function saved(Student $student): void
    {
        StatsCache::bustSchool($student->school_id);
    }

    public function deleted(Student $student): void
    {
        StatsCache::bustSchool($student->school_id);
    }

    public function restored(Student $student): void
    {
        StatsCache::bustSchool($student->school_id);
    }
}
