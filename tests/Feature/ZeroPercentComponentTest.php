<?php

namespace Tests\Feature;

use App\Filament\Teacher\Pages\ManageRubrics;
use App\Filament\Teacher\Pages\RegistroAcademico\RegistroProyectos;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Course;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ZeroPercentComponentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_disabling_and_reactivating_a_rubric_preserves_grades_and_scores(): void
    {
        // Inside the semester: components of semesters that already ended are kept as they are.
        Carbon::setTestNow('2026-04-15 10:00:00');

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
        $semester = Semester::create([
            'school_id' => $school->id, 'academic_year_id' => $academicYear->id,
            'name' => 'I Semestre 2026', 'start_date' => '2026-02-01', 'end_date' => '2026-06-01', 'is_active' => false,
        ]);

        $this->actingAs($teacher);

        // Asistencia left at 0 -> the other 4 sum to 100.
        $form = Livewire::test(ManageRubrics::class)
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

        $this->assertDatabaseMissing('evaluation_rubrics', ['subject_id' => $subject->id, 'name' => 'Asistencia']);
        $project = EvaluationRubric::where('subject_id', $subject->id)->where('name', 'Proyectos')->firstOrFail();
        $student = Student::factory()->create(['school_id' => $school->id, 'course_id' => $course->id]);
        $assessment = Assessment::create([
            'school_id' => $school->id, 'teacher_id' => $teacher->id,
            'course_id' => $course->id, 'subject_id' => $subject->id,
            'semester_id' => $semester->id, 'rubric_id' => $project->id,
            'name' => 'Etapa 1', 'max_points' => 10, 'weight_percentage' => 100,
        ]);

        $record = Livewire::test(RegistroProyectos::class)
            ->set('subjectName', $subject->name)
            ->set('courseId', $course->id)
            ->set('semesterId', $semester->id)
            ->set("scores.{$assessment->id}_{$student->id}", 8)
            ->call('saveScore', $assessment->id, $student->id);
        $score = AssessmentScore::where('assessment_id', $assessment->id)->firstOrFail();
        $grade = Grade::where('rubric_id', $project->id)->firstOrFail();

        $form->set('data.asistencia', 10)
            ->set('data.proyectos', 0)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse($project->refresh()->is_active);
        $this->assertDatabaseHas('evaluation_rubrics', ['subject_id' => $subject->id, 'name' => 'Asistencia', 'is_active' => true]);
        $record->call('loadRoster')
            ->assertSet('rubricActive', false)
            ->assertSet("scores.{$assessment->id}_{$student->id}", 8.0)
            ->set("scores.{$assessment->id}_{$student->id}", 2)
            ->call('saveScore', $assessment->id, $student->id)
            ->call('deleteAssessment', $assessment->id);

        $this->assertModelExists($assessment);
        $this->assertDatabaseHas('assessment_scores', ['id' => $score->id, 'points' => 8]);
        $this->assertDatabaseHas('grades', ['id' => $grade->id, 'rubric_id' => $project->id, 'grade' => 80]);

        $form->set('data.asistencia', 0)
            ->set('data.proyectos', 10)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($project->refresh()->is_active);
        $record->call('loadRoster')->assertSet('rubricActive', true);
    }
}
