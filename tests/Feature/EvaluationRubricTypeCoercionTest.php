<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\School;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluationRubricTypeCoercionTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_works_when_section_ids_arrive_as_strings(): void
    {
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');
        $course = Course::factory()->create(['school_id' => $school->id]);
        $subject = Subject::create([
            'school_id' => $school->id, 'teacher_id' => $teacher->id,
            'name' => 'Matemáticas', 'course_id' => $course->id,
        ]);
        $academicYear = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026',
            'start_date' => '2026-02-01', 'end_date' => '2026-12-01', 'is_active' => true,
        ]);
        Semester::create([
            'school_id' => $school->id, 'academic_year_id' => $academicYear->id,
            'name' => 'I Semestre 2026', 'start_date' => '2026-02-01', 'end_date' => '2026-06-01', 'is_active' => false,
        ]);

        $this->actingAs($teacher);

        // Simulate exactly what a CheckboxList submits: string values, not ints.
        Livewire::test(\App\Filament\Teacher\Pages\ManageRubrics::class)
            ->set('data.academic_year_id', (string) $academicYear->id)
            ->set('data.subject_name', 'Matemáticas')
            ->set('data.section_course_ids', [(string) $course->id])
            ->set('data.trabajo_cotidiano', 20)
            ->set('data.tareas', 20)
            ->set('data.pruebas', 30)
            ->set('data.asistencia', 10)
            ->set('data.proyectos', 20)
            ->set('data.passing_grade', 70)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(5, \App\Models\EvaluationRubric::where('subject_id', $subject->id)->count());
    }
}
