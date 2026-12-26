<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Support\StatsCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DashboardStatsCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_students_busts_the_admin_stats_cache(): void
    {
        $school = School::factory()->create();
        $student = Student::factory()->create(['school_id' => $school->id]);

        $cacheKey = StatsCache::adminKey($school->id);
        Cache::put($cacheKey, ['students' => 1042, 'teachers' => 0, 'courses' => 0, 'subjects' => 0], now()->addMinutes(5));

        $student->delete();

        $this->assertFalse(Cache::has(StatsCache::adminKey($school->id)), 'Expected stats_overview cache to be busted after deleting a student.');
    }
}
