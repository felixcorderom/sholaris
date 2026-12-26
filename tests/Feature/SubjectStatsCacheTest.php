<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use App\Support\StatsCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SubjectStatsCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_subject_busts_the_teacher_stats_cache(): void
    {
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');

        $subject = Subject::create([
            'school_id' => $school->id,
            'teacher_id' => $teacher->id,
            'name' => 'Matemáticas',
        ]);

        $cacheKey = StatsCache::teacherKey($teacher->id, $school->id);

        // Simulate the widget having cached a stale count of 1.
        Cache::put($cacheKey, ['subjects' => 1, 'courses' => 0, 'students' => 0, 'grades' => 0], now()->addMinutes(5));

        $subject->delete();

        $this->assertFalse(Cache::has(StatsCache::teacherKey($teacher->id, $school->id)), 'Expected the teacher stats cache to be invalidated after deleting a subject.');
    }
}
