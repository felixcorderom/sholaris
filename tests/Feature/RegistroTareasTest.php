<?php

namespace Tests\Feature;

use App\Filament\Teacher\Pages\RegistroAcademico\RegistroTareas;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\School;
use App\Models\SectionObservation;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistroTareasTest extends TestCase
{
    use RefreshDatabase;

    private function makeScenario(): array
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

        $rubric = EvaluationRubric::create([
            'course_id' => $course->id, 'semester_id' => $semester->id, 'subject_id' => $subject->id,
            'name' => 'Tareas', 'percentage' => 10, 'passing_grade' => 70, 'sort_order' => 0,
        ]);

        $student = Student::factory()->create([
            'school_id' => $school->id, 'course_id' => $course->id,
            'id_number' => '402860804', 'last_name' => 'Aguilar', 'first_name' => 'José',
        ]);

        return compact('school', 'teacher', 'course', 'subject', 'semester', 'rubric', 'student');
    }

    public function test_teacher_can_create_a_task_and_it_appears_in_the_roster(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'semester' => $semester] = $this->makeScenario();

        $this->actingAs($teacher);

        Livewire::test(RegistroTareas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->call('openNewAssessment')
            ->set('assessmentName', 'Tarea 1')
            ->set('assessmentMaxPoints', 10)
            ->set('assessmentWeight', 50)
            ->call('saveAssessment')
            ->assertSet('showAssessmentModal', false);

        $assessment = Assessment::where('name', 'Tarea 1')->first();

        $this->assertNotNull($assessment);
        $this->assertEquals(10, (float) $assessment->max_points);
        $this->assertEquals(50, (float) $assessment->weight_percentage);
    }

    public function test_a_blank_score_does_not_count_against_the_student_but_an_explicit_zero_does(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester, 'rubric' => $rubric, 'student' => $student] = $this->makeScenario();

        $taskOne = Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $rubric->id,
            'name' => 'Tarea 1', 'max_points' => 10, 'weight_percentage' => 50, 'sort_order' => 1,
        ]);
        $taskTwo = Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $rubric->id,
            'name' => 'Tarea 2', 'max_points' => 10, 'weight_percentage' => 50, 'sort_order' => 2,
        ]);

        $this->actingAs($teacher);

        $component = Livewire::test(RegistroTareas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        // Only "Tarea 1" is scored with an explicit 0 (not presented); "Tarea 2" stays blank (not assigned).
        $component->set("scores.{$taskOne->id}_{$student->id}", 0)
            ->call('saveScore', $taskOne->id, $student->id);

        // Tarea 1: 0/10*100=0, *50%=0. Tarea 2 is blank so it must not contribute or force a 0.
        $this->assertEquals(0.0, $component->instance()->computeFinalPercentage($student->id));

        $grade = Grade::where('student_id', $student->id)->where('rubric_id', $rubric->id)->first();

        $this->assertNotNull($grade);
        $this->assertEquals(0.0, (float) $grade->grade);
    }

    public function test_deleting_a_task_removes_its_scores(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester, 'rubric' => $rubric, 'student' => $student] = $this->makeScenario();

        $task = Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $rubric->id,
            'name' => 'Tarea 1', 'max_points' => 10, 'weight_percentage' => 50, 'sort_order' => 1,
        ]);

        $this->actingAs($teacher);

        $component = Livewire::test(RegistroTareas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        $component->set("scores.{$task->id}_{$student->id}", 8)
            ->call('saveScore', $task->id, $student->id);

        $gradeKey = ['student_id' => $student->id, 'rubric_id' => $rubric->id];
        $this->assertDatabaseHas('grades', $gradeKey + ['grade' => 40]);

        $component->call('mountAction', 'deleteAssessment', ['assessmentId' => $task->id])
            ->assertSee('Eliminar '.$task->name)
            ->call('callMountedAction');

        $this->assertDatabaseMissing('grades', $gradeKey);

        $this->assertDatabaseMissing('assessments', ['id' => $task->id]);
        $this->assertDatabaseMissing('assessment_scores', ['assessment_id' => $task->id]);
    }

    public function test_teacher_can_save_section_observations(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester] = $this->makeScenario();

        $this->actingAs($teacher);

        Livewire::test(RegistroTareas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->set('observationNote', 'Buen desempeño general.')
            ->call('saveObservation');

        $observation = SectionObservation::where('course_id', $course->id)
            ->where('subject_id', $subject->id)
            ->where('semester_id', $semester->id)
            ->first();

        $this->assertNotNull($observation);
        $this->assertEquals('Buen desempeño general.', $observation->note);
    }

    public function test_page_shows_warning_when_tareas_rubric_is_not_configured(): void
    {
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');

        $course = Course::factory()->create(['school_id' => $school->id]);
        Subject::create([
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

        $this->actingAs($teacher);

        Livewire::test(RegistroTareas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->assertSet('rubricConfigured', false)
            ->assertSet('students', []);
    }

    public function test_tareas_and_pruebas_assessments_do_not_mix_for_the_same_subject(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester, 'rubric' => $tareasRubric] = $this->makeScenario();

        $pruebasRubric = EvaluationRubric::create([
            'course_id' => $course->id, 'semester_id' => $semester->id, 'subject_id' => $subject->id,
            'name' => 'Pruebas', 'percentage' => 45, 'passing_grade' => 70, 'sort_order' => 1,
        ]);

        Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $pruebasRubric->id,
            'name' => 'I Examen', 'max_points' => 100, 'weight_percentage' => 100, 'sort_order' => 1,
        ]);
        Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $tareasRubric->id,
            'name' => 'Tarea 1', 'max_points' => 10, 'weight_percentage' => 100, 'sort_order' => 1,
        ]);

        $this->actingAs($teacher);

        $component = Livewire::test(RegistroTareas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        $assessments = $component->get('assessments');

        $this->assertCount(1, $assessments);
        $this->assertSame('Tarea 1', array_values($assessments)[0]['name']);
    }
}
