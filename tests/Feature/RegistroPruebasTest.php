<?php

namespace Tests\Feature;

use App\Filament\Teacher\Pages\RegistroAcademico\RegistroPruebas;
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

class RegistroPruebasTest extends TestCase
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
            'name' => 'Pruebas', 'percentage' => 45, 'passing_grade' => 70, 'sort_order' => 0,
        ]);

        $student = Student::factory()->create([
            'school_id' => $school->id, 'course_id' => $course->id,
            'id_number' => '402860804', 'last_name' => 'Aguilar', 'first_name' => 'José',
        ]);

        return compact('school', 'teacher', 'course', 'subject', 'semester', 'rubric', 'student');
    }

    public function test_teacher_can_create_an_assessment_and_it_appears_in_the_roster(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'semester' => $semester] = $this->makeScenario();

        $this->actingAs($teacher);

        Livewire::test(RegistroPruebas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->call('openNewAssessment')
            ->set('assessmentName', 'I Examen')
            ->set('assessmentMaxPoints', 82)
            ->set('assessmentWeight', 25)
            ->call('saveAssessment')
            ->assertSet('showAssessmentModal', false);

        $assessment = Assessment::where('name', 'I Examen')->first();

        $this->assertNotNull($assessment);
        $this->assertEquals(82, (float) $assessment->max_points);
        $this->assertEquals(25, (float) $assessment->weight_percentage);
        $this->assertEquals($course->id, $assessment->course_id);
        $this->assertEquals($semester->id, $assessment->semester_id);
    }

    public function test_entering_a_score_computes_nota_and_writes_the_weighted_grade(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester, 'rubric' => $rubric, 'student' => $student] = $this->makeScenario();

        $assessment = Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $rubric->id,
            'name' => 'I Examen', 'max_points' => 82, 'weight_percentage' => 25, 'sort_order' => 1,
        ]);

        $this->actingAs($teacher);

        $component = Livewire::test(RegistroPruebas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        $key = "{$assessment->id}_{$student->id}";

        $component->set("scores.{$key}", 53)
            ->call('saveScore', $assessment->id, $student->id);

        // Nota = 53/82*100 = 64.63, Contribución = 64.63 * 25% = 16.16
        $nota = round((53 / 82) * 100, 2);
        $contribution = round($nota * 0.25, 2);

        $this->assertEquals($nota, $component->instance()->computeNota($assessment->id, $student->id));
        $this->assertEquals($contribution, $component->instance()->computeFinalPercentage($student->id));

        $grade = Grade::where('student_id', $student->id)
            ->where('rubric_id', $rubric->id)
            ->where('semester_id', $semester->id)
            ->first();

        $this->assertNotNull($grade);
        $this->assertEquals($contribution, (float) $grade->grade);
    }

    public function test_multiple_assessments_sum_into_the_final_percentage(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester, 'rubric' => $rubric, 'student' => $student] = $this->makeScenario();

        $examOne = Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $rubric->id,
            'name' => 'I Examen', 'max_points' => 100, 'weight_percentage' => 60, 'sort_order' => 1,
        ]);
        $examTwo = Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $rubric->id,
            'name' => 'II Examen', 'max_points' => 50, 'weight_percentage' => 40, 'sort_order' => 2,
        ]);

        $this->actingAs($teacher);

        $component = Livewire::test(RegistroPruebas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        $component->set("scores.{$examOne->id}_{$student->id}", 90)
            ->call('saveScore', $examOne->id, $student->id);
        $component->set("scores.{$examTwo->id}_{$student->id}", 40)
            ->call('saveScore', $examTwo->id, $student->id);

        // Exam 1: 90/100*100=90, *60% = 54. Exam 2: 40/50*100=80, *40% = 32. Total = 86
        $expected = round((90 * 0.6) + (80 * 0.4), 2);

        $grade = Grade::where('student_id', $student->id)->where('rubric_id', $rubric->id)->first();

        $this->assertEquals($expected, (float) $grade->grade);

        $component->call('deleteAssessment', $examOne->id);

        $this->assertEquals(32.0, (float) $grade->fresh()->grade);
    }

    public function test_deleting_an_assessment_removes_its_scores_and_recalculates(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester, 'rubric' => $rubric, 'student' => $student] = $this->makeScenario();

        $assessment = Assessment::create([
            'school_id' => $subject->school_id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id, 'semester_id' => $semester->id,
            'rubric_id' => $rubric->id,
            'name' => 'I Examen', 'max_points' => 100, 'weight_percentage' => 25, 'sort_order' => 1,
        ]);

        $ungraded = $assessment->replicate();
        $ungraded->fill(['name' => 'II Examen', 'sort_order' => 2])->save();

        $this->actingAs($teacher);

        $component = Livewire::test(RegistroPruebas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id);

        $component->set("scores.{$assessment->id}_{$student->id}", 80)
            ->call('saveScore', $assessment->id, $student->id);

        $gradeKey = ['student_id' => $student->id, 'rubric_id' => $rubric->id];
        $this->assertDatabaseHas('grades', $gradeKey + ['grade' => 20]);

        $component->call('deleteAssessment', $assessment->id);

        $this->assertDatabaseMissing('grades', $gradeKey);

        $this->assertDatabaseMissing('assessments', ['id' => $assessment->id]);
        $this->assertDatabaseMissing('assessment_scores', ['assessment_id' => $assessment->id]);
        $this->assertModelExists($ungraded);
    }

    public function test_teacher_can_save_section_observations(): void
    {
        ['teacher' => $teacher, 'course' => $course, 'subject' => $subject, 'semester' => $semester] = $this->makeScenario();

        $this->actingAs($teacher);

        Livewire::test(RegistroPruebas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->set('observationNote', 'Grupo participativo, buen avance.')
            ->call('saveObservation');

        $observation = SectionObservation::where('course_id', $course->id)
            ->where('subject_id', $subject->id)
            ->where('semester_id', $semester->id)
            ->first();

        $this->assertNotNull($observation);
        $this->assertEquals('Grupo participativo, buen avance.', $observation->note);
    }

    public function test_page_shows_warning_when_pruebas_rubric_is_not_configured(): void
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

        Livewire::test(RegistroPruebas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->assertSet('rubricConfigured', false)
            ->assertSet('students', []);
    }
}
