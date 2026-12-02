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

class EvaluacionTrabajoCotidianoSaveAllTest extends TestCase
{
    use RefreshDatabase;

    public function test_save_all_button_saves_every_entered_percentage_and_shows_success_notification(): void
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

        EvaluationRubric::create([
            'course_id' => $course->id, 'semester_id' => $semester->id, 'subject_id' => $subject->id,
            'name' => 'Trabajo Cotidiano', 'percentage' => 25, 'passing_grade' => 70, 'sort_order' => 0,
        ]);

        $student1 = Student::factory()->create(['school_id' => $school->id, 'course_id' => $course->id]);
        $student2 = Student::factory()->create(['school_id' => $school->id, 'course_id' => $course->id]);

        $this->actingAs($teacher);

        Livewire::test(EvaluacionTrabajoCotidiano::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->set("percentages.{$student1->id}", 20)
            ->set("percentages.{$student2->id}", 23)
            ->call('saveAll')
            ->assertNotified('Evaluación guardada')
            ->call('loadRoster')
            ->assertSet("percentages.{$student1->id}", 20.0)
            ->assertSet("percentages.{$student2->id}", 23.0);

        $this->assertEquals(2, Grade::where('subject_id', $subject->id)->count());
        $this->assertEquals(80.0, (float) Grade::where('student_id', $student1->id)->first()->grade);
        $this->assertEquals(92.0, (float) Grade::where('student_id', $student2->id)->first()->grade);
    }
}
