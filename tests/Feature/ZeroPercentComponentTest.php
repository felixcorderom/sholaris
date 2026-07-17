<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\EvaluationRubric;
use App\Models\School;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ZeroPercentComponentTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_with_a_component_at_zero_percent_skips_it_instead_of_erroring(): void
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

        // Asistencia left at 0 -> the other 4 sum to 100.
        Livewire::test(\App\Filament\Teacher\Pages\ManageRubrics::class)
            ->set('data.academic_year_id', (string) $academicYear->id)
            ->set('data.subject_name', 'Matemáticas')
            ->set('data.section_course_ids', [(string) $course->id])
            ->set('data.trabajo_cotidiano', 30)
            ->set('data.tareas', 30)
            ->set('data.pruebas', 30)
            ->set('data.asistencia', 0)
            ->set('data.proyectos', 10)
            ->set('data.passing_grade', 70)
            ->call('save')
            ->assertHasNoErrors();

        $rubrics = EvaluationRubric::where('subject_id', $subject->id)->pluck('percentage', 'name');
        dump($rubrics->toArray());

        $this->assertCount(4, $rubrics);
        $this->assertFalse($rubrics->has('Asistencia'));

        // Now bump Asistencia up and drop Proyectos to 0 -> Asistencia should
        // appear, Proyectos' previously-saved row should be gone.
        Livewire::test(\App\Filament\Teacher\Pages\ManageRubrics::class)
            ->set('data.academic_year_id', (string) $academicYear->id)
            ->set('data.subject_name', 'Matemáticas')
            ->set('data.section_course_ids', [(string) $course->id])
            ->set('data.trabajo_cotidiano', 30)
            ->set('data.tareas', 30)
            ->set('data.pruebas', 30)
            ->set('data.asistencia', 10)
            ->set('data.proyectos', 0)
            ->set('data.passing_grade', 70)
            ->call('save')
            ->assertHasNoErrors();

        $rubrics2 = EvaluationRubric::where('subject_id', $subject->id)->pluck('percentage', 'name');
        dump($rubrics2->toArray());

        $this->assertCount(4, $rubrics2);
        $this->assertTrue($rubrics2->has('Asistencia'));
        $this->assertFalse($rubrics2->has('Proyectos'));
    }
}
