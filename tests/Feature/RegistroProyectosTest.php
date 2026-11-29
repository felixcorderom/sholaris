<?php

namespace Tests\Feature;

use App\Filament\Teacher\Pages\RegistroAcademico\RegistroProyectos;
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

class RegistroProyectosTest extends TestCase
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
            'name' => 'Proyectos', 'percentage' => 15, 'passing_grade' => 70, 'sort_order' => 0,
        ]);

        $student = Student::factory()->create([
            'school_id' => $school->id, 'course_id' => $course->id,
            'id_number' => '402860804', 'last_name' => 'Aguilar', 'first_name' => 'José',
        ]);

        return compact('school', 'teacher', 'course', 'subject', 'semester', 'rubric', 'student');
    }

    public function test_teacher_can_create_a_stage_and_it_appears_in_the_roster(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'semester' => $semester] = $this->makeScenario();

        $this->actingAs($teacher);

        Livewire::test(RegistroProyectos::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->call('openNewAssessment')
            ->set('assessmentName', 'Entrega Avance 1')
            ->set('assessmentMaxPoints', 10)
            ->set('assessmentWeight', 40)
            ->call('saveAssessment')
            ->assertSet('showAssessmentModal', false);

        $assessment = Assessment::where('name', 'Entrega Avance 1')->first();

        $this->assertNotNull($assessment);
        $this->assertEquals(10, (float) $assessment->max_points);
        $this->assertEquals(40, (float) $assessment->weight_percentage);
    }

    public function test_entering_a_score_computes_the_weighted_grade_for_the_stage(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester, 'rubric' => $rubric, 'student' => $student] = $this->makeScenario();

        $stage = Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $rubric->id,
            'name' => 'Entrega Avance 1', 'max_points' => 10, 'weight_percentage' => 40, 'sort_order' => 1,
        ]);

        $this->actingAs($teacher);

        $component = Livewire::test(RegistroProyectos::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        $component->set("scores.{$stage->id}_{$student->id}", 8)
            ->call('saveScore', $stage->id, $student->id);

        // Nota = 8/10*100 = 80, Contribución = 80 * 40% = 32
        $this->assertEquals(80.0, $component->instance()->computeNota($stage->id, $student->id));
        $this->assertEquals(32.0, $component->instance()->computeFinalPercentage($student->id));

        $grade = Grade::where('student_id', $student->id)->where('rubric_id', $rubric->id)->first();

        $this->assertNotNull($grade);
        $this->assertEquals(32.0, (float) $grade->grade);
    }

    public function test_deleting_a_stage_removes_its_scores(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester, 'rubric' => $rubric, 'student' => $student] = $this->makeScenario();

        $stage = Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $rubric->id,
            'name' => 'Entrega Avance 1', 'max_points' => 10, 'weight_percentage' => 40, 'sort_order' => 1,
        ]);

        $this->actingAs($teacher);

        $component = Livewire::test(RegistroProyectos::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        $component->set("scores.{$stage->id}_{$student->id}", 7)
            ->call('saveScore', $stage->id, $student->id);

        $gradeKey = ['student_id' => $student->id, 'rubric_id' => $rubric->id];
        $this->assertDatabaseHas('grades', $gradeKey + ['grade' => 28]);

        $component->call('deleteAssessment', $stage->id);

        $this->assertDatabaseMissing('grades', $gradeKey);

        $this->assertDatabaseMissing('assessments', ['id' => $stage->id]);
        $this->assertDatabaseMissing('assessment_scores', ['assessment_id' => $stage->id]);
    }

    public function test_teacher_can_save_section_observations(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester] = $this->makeScenario();

        $this->actingAs($teacher);

        Livewire::test(RegistroProyectos::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->set('observationNote', 'Proyecto avanza según lo esperado.')
            ->call('saveObservation');

        $observation = SectionObservation::where('course_id', $course->id)
            ->where('subject_id', $subject->id)
            ->where('semester_id', $semester->id)
            ->first();

        $this->assertNotNull($observation);
        $this->assertEquals('Proyecto avanza según lo esperado.', $observation->note);
    }

    public function test_page_shows_warning_when_proyectos_rubric_is_not_configured(): void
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

        Livewire::test(RegistroProyectos::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->assertSet('rubricConfigured', false)
            ->assertSet('students', []);
    }

    public function test_proyectos_stages_do_not_mix_with_other_rubric_categories(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester, 'rubric' => $proyectosRubric] = $this->makeScenario();

        $tareasRubric = EvaluationRubric::create([
            'course_id' => $course->id, 'semester_id' => $semester->id, 'subject_id' => $subject->id,
            'name' => 'Tareas', 'percentage' => 10, 'passing_grade' => 70, 'sort_order' => 1,
        ]);

        Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $tareasRubric->id,
            'name' => 'Tarea 1', 'max_points' => 10, 'weight_percentage' => 100, 'sort_order' => 1,
        ]);
        Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $proyectosRubric->id,
            'name' => 'Entrega Avance 1', 'max_points' => 10, 'weight_percentage' => 100, 'sort_order' => 1,
        ]);

        $this->actingAs($teacher);

        $component = Livewire::test(RegistroProyectos::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        $assessments = $component->get('assessments');

        $this->assertCount(1, $assessments);
        $this->assertSame('Entrega Avance 1', array_values($assessments)[0]['name']);
    }
}
