<?php

namespace Tests\Feature;

use App\Filament\Teacher\Pages\ManageRubrics;
use App\Models\Course;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManageRubricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders_when_teacher_has_subjects_without_a_section_assigned(): void
    {
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');
        $course = Course::factory()->create(['school_id' => $school->id]);

        // One subject with no section assigned yet (matches real seeded data gaps)...
        Subject::create([
            'school_id' => $school->id,
            'teacher_id' => $teacher->id,
            'name' => 'Matemáticas',
            'course_id' => null,
        ]);
        // ...and another with the same name that does have a section.
        Subject::create([
            'school_id' => $school->id,
            'teacher_id' => $teacher->id,
            'name' => 'Matemáticas',
            'course_id' => $course->id,
        ]);

        $this->actingAs($teacher);

        Livewire::test(ManageRubrics::class)
            ->set('data.subject_name', 'Matemáticas')
            ->assertSuccessful();
    }
}
