<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Exports\GridExport;
use App\Filament\Teacher\Pages\RegistroAcademico\RegistroTareas;
use App\Filament\Teacher\Pages\TakeAttendance;
use App\Filament\Teacher\Resources\GradeResource;
use App\Filament\Teacher\Resources\GradeResource\Pages\CreateGrade;
use App\Filament\Teacher\Resources\GradeResource\Pages\EditGrade;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AcademicRecordFixesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $teacher;

    private Course $course;

    private Subject $subject;

    private Semester $semester;

    private EvaluationRubric $tareas;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-04-15 10:00:00');

        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        $this->school = School::factory()->create();
        $this->teacher = User::factory()->create(['school_id' => $this->school->id]);
        $this->teacher->assignRole('teacher');

        $this->course = Course::factory()->create(['school_id' => $this->school->id]);
        $this->subject = Subject::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'course_id' => $this->course->id, 'name' => 'Matemáticas', 'lessons' => 5,
        ]);

        $academicYear = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026',
            'start_date' => '2026-02-01', 'end_date' => '2026-12-01', 'is_active' => true,
        ]);
        $this->semester = Semester::create([
            'school_id' => $this->school->id, 'academic_year_id' => $academicYear->id,
            'name' => 'I Semestre 2026', 'start_date' => '2026-02-01', 'end_date' => '2026-06-30', 'is_active' => true,
        ]);

        $this->tareas = $this->rubric('Tareas', 10);

        $this->student = Student::factory()->create([
            'school_id' => $this->school->id, 'course_id' => $this->course->id,
        ]);

        $this->actingAs($this->teacher);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ── 5. Calculated components have a single writer ────────────

    public function test_grade_form_does_not_accept_a_calculated_component(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('teacher'));
        $cotidiano = $this->rubric('Trabajo Cotidiano', 40);

        Livewire::test(CreateGrade::class)
            ->fillForm([
                'subject_id' => $this->subject->id,
                'semester_id' => $this->semester->id,
                'student_id' => $this->student->id,
                'rubric_id' => $this->tareas->id,
                'grade' => 90,
            ])
            ->call('create')
            ->assertHasFormErrors(['rubric_id']);

        $this->assertDatabaseMissing('grades', ['rubric_id' => $this->tareas->id]);

        Livewire::test(CreateGrade::class)
            ->fillForm([
                'subject_id' => $this->subject->id,
                'semester_id' => $this->semester->id,
                'student_id' => $this->student->id,
                'rubric_id' => $cotidiano->id,
                'grade' => 90,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('grades', ['rubric_id' => $cotidiano->id, 'grade' => 90]);
    }

    public function test_a_calculated_grade_cannot_be_edited_by_hand(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('teacher'));
        $grade = $this->grade($this->tareas, 80);
        $manual = $this->grade($this->rubric('Trabajo Cotidiano', 40), 80);

        $this->assertFalse(GradeResource::canChangeByHand($grade));
        $this->assertTrue(GradeResource::canChangeByHand($manual));

        Livewire::test(EditGrade::class, ['record' => $grade->getRouteKey()])->assertForbidden();
        Livewire::test(EditGrade::class, ['record' => $manual->getRouteKey()])->assertOk();
    }

    // ── 6. A score can be cleared ────────────────────────────────

    public function test_emptying_a_cell_clears_the_score_and_the_component_grade(): void
    {
        $task = $this->assessment('Tarea 1', 50);

        $page = $this->openRegistro()
            ->set("scores.{$task->id}_{$this->student->id}", 8)
            ->call('saveScore', $task->id, $this->student->id);

        $this->assertDatabaseHas('assessment_scores', ['assessment_id' => $task->id, 'student_id' => $this->student->id]);
        $this->assertDatabaseHas('grades', ['rubric_id' => $this->tareas->id, 'student_id' => $this->student->id]);

        $page->set("scores.{$task->id}_{$this->student->id}", '')
            ->call('saveScore', $task->id, $this->student->id)
            ->assertSet("scores.{$task->id}_{$this->student->id}", null)
            ->assertSet("fieldStatus.{$task->id}_{$this->student->id}", 'new');

        $this->assertDatabaseMissing('assessment_scores', ['assessment_id' => $task->id, 'student_id' => $this->student->id]);
        $this->assertDatabaseMissing('grades', ['rubric_id' => $this->tareas->id, 'student_id' => $this->student->id]);
    }

    public function test_clearing_one_score_recalculates_the_grade_from_the_others(): void
    {
        $first = $this->assessment('Tarea 1', 50);
        $second = $this->assessment('Tarea 2', 50);

        $page = $this->openRegistro()
            ->set("scores.{$first->id}_{$this->student->id}", 10)
            ->call('saveScore', $first->id, $this->student->id)
            ->set("scores.{$second->id}_{$this->student->id}", 6)
            ->call('saveScore', $second->id, $this->student->id);

        $this->assertEquals(80.0, (float) $this->componentGrade()->grade);

        $page->set("scores.{$second->id}_{$this->student->id}", '  ')
            ->call('saveScore', $second->id, $this->student->id);

        $this->assertEquals(50.0, (float) $this->componentGrade()->grade);
    }

    // ── 7. Weights can't add up to more than 100 % ───────────────

    public function test_assessment_weights_cannot_exceed_100_percent(): void
    {
        $this->assessment('Tarea 1', 60);

        $this->openRegistro()
            ->call('openNewAssessment')
            ->set('assessmentName', 'Tarea 2')
            ->set('assessmentMaxPoints', 10)
            ->set('assessmentWeight', 50)
            ->call('saveAssessment')
            ->assertNotified('No se pudo guardar')
            ->assertSet('showAssessmentModal', true);

        $this->assertDatabaseMissing('assessments', ['name' => 'Tarea 2']);

        $this->expectException(BusinessRuleException::class);
        $this->assessment('Tarea 3', 40.01);
    }

    public function test_a_component_already_over_100_percent_can_still_be_lowered(): void
    {
        $first = $this->assessment('Tarea 1', 70);
        $second = $this->assessment('Tarea 2', 30);
        // Data from before the rule existed.
        Assessment::whereKey($second->id)->update(['weight_percentage' => 60]);
        $second->refresh();

        $second->update(['weight_percentage' => 40]);
        $first->update(['name' => 'Tarea 1 corregida']);

        $this->assertEquals(40.0, (float) $second->fresh()->weight_percentage);

        $this->expectException(BusinessRuleException::class);
        $second->update(['weight_percentage' => 45]);
    }

    public function test_page_reports_the_weight_total(): void
    {
        $this->assessment('Tarea 1', 60);

        $this->openRegistro()
            ->assertSet('weightTotal', 60.0)
            ->assertSee('Las evaluaciones suman')
            ->assertSee('Deben sumar 100 %');
    }

    // ── 8. The Excel file only has saved data ────────────────────

    public function test_excel_export_uses_saved_scores_not_unsaved_edits(): void
    {
        Excel::fake();
        $task = $this->assessment('Tarea 1', 100);
        AssessmentScore::create(['assessment_id' => $task->id, 'student_id' => $this->student->id, 'points' => 8]);

        $this->openRegistro()
            // Typed but never saved (no saveScore), and an out-of-range value.
            ->set("scores.{$task->id}_{$this->student->id}", 99)
            ->call('downloadExcel');

        Excel::assertDownloaded('registro-tareas.xlsx', function (GridExport $export): bool {
            $row = $export->array()[0];

            // Cédula, Nombre, Pts, Nota, %, % final
            return $row[2] === 8.0 && $row[3] === 80.0 && $row[4] === 80.0 && $row[5] === 80.0;
        });
    }

    // ── 9. Attendance date and semester ──────────────────────────

    public function test_attendance_cannot_be_recorded_in_the_future(): void
    {
        $this->expectExceptionObject(new BusinessRuleException('No se puede registrar asistencia en una fecha futura.'));

        $this->attendance(['date' => '2026-04-16']);
    }

    public function test_attendance_date_must_fall_inside_its_semester(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('La fecha debe estar dentro del I Semestre 2026');

        $this->attendance(['date' => '2026-01-20']);
    }

    public function test_attendance_requires_a_semester(): void
    {
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Selecciona el semestre de la asistencia.');

        $this->attendance(['semester_id' => null]);
    }

    public function test_net_tardies_are_counted_only_within_the_semester(): void
    {
        $this->attendance(['tardia_injustificada' => 2]);

        $this->assertSame([$this->student->id => 2], AttendanceRecord::getNetTardiasInjustificadasBatch([$this->student->id], $this->subject->id, $this->semester->id));
        $this->assertSame([], AttendanceRecord::getNetTardiasInjustificadasBatch([$this->student->id], $this->subject->id, null));
        $this->assertSame(0, AttendanceRecord::getNetTardiasInjustificadas($this->student->id, $this->subject->id, null));
    }

    public function test_attendance_page_picks_the_semester_of_the_chosen_date(): void
    {
        $second = Semester::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->semester->academic_year_id,
            'name' => 'II Semestre 2026', 'start_date' => '2026-07-01', 'end_date' => '2026-12-01',
        ]);

        Livewire::test(TakeAttendance::class)
            ->assertSet('semesterId', $this->semester->id)
            ->set('semesterId', $second->id)
            ->set('date', '2026-03-10')
            ->assertSet('semesterId', $this->semester->id);
    }

    public function test_attendance_page_rejects_a_date_outside_the_semester(): void
    {
        Livewire::test(TakeAttendance::class)
            ->set('subjectId', $this->subject->id)
            ->set('date', '2026-01-20')
            ->set('lessons', 2)
            ->call('saveAll')
            ->assertNotified('Guardado con errores')
            ->assertSee('La fecha debe estar dentro del I Semestre 2026');

        $this->assertDatabaseMissing('attendance_records', ['student_id' => $this->student->id]);
    }

    // ── Helpers ──────────────────────────────────────────────────

    private function rubric(string $name, float $percentage): EvaluationRubric
    {
        return EvaluationRubric::create([
            'course_id' => $this->course->id, 'semester_id' => $this->semester->id, 'subject_id' => $this->subject->id,
            'name' => $name, 'percentage' => $percentage, 'passing_grade' => 70, 'sort_order' => 0,
        ]);
    }

    private function assessment(string $name, float $weight): Assessment
    {
        return Assessment::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'course_id' => $this->course->id, 'subject_id' => $this->subject->id, 'semester_id' => $this->semester->id,
            'rubric_id' => $this->tareas->id,
            'name' => $name, 'max_points' => 10, 'weight_percentage' => $weight, 'sort_order' => 1,
        ]);
    }

    private function grade(EvaluationRubric $rubric, float $value): Grade
    {
        return Grade::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'student_id' => $this->student->id, 'subject_id' => $this->subject->id,
            'semester_id' => $this->semester->id, 'rubric_id' => $rubric->id,
            'grade' => $value, 'grade_date' => today(),
        ]);
    }

    private function componentGrade(): Grade
    {
        return Grade::where('rubric_id', $this->tareas->id)->where('student_id', $this->student->id)->firstOrFail();
    }

    private function openRegistro()
    {
        return Livewire::test(RegistroTareas::class)
            ->set('subjectName', 'Matemáticas')
            ->set('courseId', $this->course->id)
            ->set('semesterId', $this->semester->id);
    }

    private function attendance(array $overrides = []): AttendanceRecord
    {
        return AttendanceRecord::create($overrides + [
            'school_id' => $this->school->id,
            'teacher_id' => $this->teacher->id,
            'subject_id' => $this->subject->id,
            'course_id' => $this->course->id,
            'student_id' => $this->student->id,
            'semester_id' => $this->semester->id,
            'date' => '2026-04-15',
            'lessons' => 2,
        ]);
    }
}
