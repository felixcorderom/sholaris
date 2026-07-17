<?php

namespace Tests\Feature;

use App\Filament\Teacher\Widgets\TeacherStatsOverview;
use App\Models\Course;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeacherLessonsStatTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_lessons_stat_sums_across_all_assigned_groups(): void
    {
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');

        $courseA = Course::factory()->create(['school_id' => $school->id]);
        $courseB = Course::factory()->create(['school_id' => $school->id]);
        $courseC = Course::factory()->create(['school_id' => $school->id]);

        // Same subject, 3 different groups/sections, each with its own lessons count.
        Subject::create(['school_id' => $school->id, 'teacher_id' => $teacher->id, 'course_id' => $courseA->id, 'name' => 'Matemáticas', 'lessons' => 5]);
        Subject::create(['school_id' => $school->id, 'teacher_id' => $teacher->id, 'course_id' => $courseB->id, 'name' => 'Matemáticas', 'lessons' => 5]);
        Subject::create(['school_id' => $school->id, 'teacher_id' => $teacher->id, 'course_id' => $courseC->id, 'name' => 'Español', 'lessons' => 4]);

        $this->actingAs($teacher);

        Livewire::test(TeacherStatsOverview::class)
            ->assertSee('14'); // 5 + 5 + 4
    }
}
