<?php

namespace Tests\Feature;

use App\Filament\Teacher\Pages\RegistroAcademico\EvaluacionTrabajoCotidiano;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EvaluacionTrabajoCotidianoTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_enter_and_save_periodo_percentages_for_the_roster(): void
    {
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');

        $course = Course::factory()->create(['school_id' => $school->id]);
        $subject = Subject::create([
            'school_id' => $school->id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'name' => 'Matemáticas', 'lessons' => 5,
        ]);

        $academicYear = AcademicYear::create([
            'school_id' => $school->id, 'name' => '2026',
            'start_date' => '2026-02-01', 'end_date' => '2026-12-01', 'is_active' => true,
        ]);
        $semester = Semester::create([
            'school_id' => $school->id, 'academic_year_id' => $academicYear->id,
            'name' => 'I Semestre 2026', 'start_date' => '2026-02-01', 'end_date' => '2026-06-01', 'is_active' => true,
        ]);

        // Trabajo Cotidiano rubric must already exist (configured via Componentes de Calificación)
        $rubric = EvaluationRubric::create([
            'course_id' => $course->id, 'semester_id' => $semester->id, 'subject_id' => $subject->id,
            'name' => 'Trabajo Cotidiano', 'percentage' => 25, 'passing_grade' => 70, 'sort_order' => 0,
        ]);

        $student1 = Student::factory()->create(['school_id' => $school->id, 'course_id' => $course->id, 'id_number' => '402860804', 'last_name' => 'Aguilar', 'first_name' => 'José']);
        $student2 = Student::factory()->create(['school_id' => $school->id, 'course_id' => $course->id, 'id_number' => '402870363', 'last_name' => 'Alfaro', 'first_name' => 'Thamara']);

        $this->actingAs($teacher);

        $component = Livewire::test(EvaluacionTrabajoCotidiano::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        // Roster loaded with both students
        $component->assertSet('students.0.id_number', '402860804')
            ->assertSee('% obtenido (máx. 25 %)')
            ->set("percentages.{$student1->id}", 25.01)
            ->call('saveField', $student1->id)
            ->assertSet("fieldStatus.{$student1->id}", 'error');
        $this->assertDatabaseMissing('grades', ['student_id' => $student1->id, 'rubric_id' => $rubric->id]);

        $component->set("percentages.{$student1->id}", 25)
            ->call('saveField', $student1->id);

        $grade = Grade::where('student_id', $student1->id)
            ->where('rubric_id', $rubric->id)
            ->first();

        $this->assertNotNull($grade);
        $this->assertEquals(100, (float) $grade->grade);
        $this->assertEquals($subject->id, $grade->subject_id);
        $this->assertEquals($teacher->id, $grade->teacher_id);
        $this->assertEquals($semester->id, $grade->semester_id);

        // Re-mounting with the same section should autoload the saved value.
        Livewire::test(EvaluacionTrabajoCotidiano::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->assertSet("percentages.{$student1->id}", 25.0)
            ->assertSet("percentages.{$student2->id}", null);
    }
}
