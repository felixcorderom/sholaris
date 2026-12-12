<?php

namespace Tests\Feature;

use App\Filament\Pages\SchoolSettingsPage;
use App\Filament\Teacher\Pages\AttendanceReport;
use App\Filament\Teacher\Pages\ManageRubrics;
use App\Filament\Teacher\Pages\TakeAttendance;
use App\Models\AcademicYear;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\EvaluationRubric;
use App\Models\Grade;
use App\Models\School;
use App\Models\SchoolSettings;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\PassingGrade;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $teacher;

    private User $admin;

    private Course $course;

    private Subject $subject;

    private AcademicYear $academicYear;

    private Semester $semester;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-04-15 10:00:00');

        foreach (['admin', 'teacher'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->school = School::factory()->create();
        $this->admin = User::factory()->create(['school_id' => $this->school->id]);
        $this->admin->assignRole('admin');
        $this->teacher = User::factory()->create(['school_id' => $this->school->id]);
        $this->teacher->assignRole('teacher');

        $this->course = Course::factory()->create(['school_id' => $this->school->id]);
        $this->subject = Subject::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'course_id' => $this->course->id, 'name' => 'Matemáticas', 'lessons' => 5,
        ]);
        $this->academicYear = AcademicYear::create([
            'school_id' => $this->school->id, 'name' => '2026',
            'start_date' => '2026-02-01', 'end_date' => '2026-12-01', 'is_active' => true,
        ]);
        $this->semester = Semester::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->academicYear->id,
            'name' => 'I Semestre 2026', 'start_date' => '2026-02-01', 'end_date' => '2026-06-30', 'is_active' => true,
        ]);
        $this->student = Student::factory()->create([
            'school_id' => $this->school->id, 'course_id' => $this->course->id,
            'first_name' => 'Ana', 'last_name' => 'Solano',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // ── Passing grade: one per school, set by the admin ──────────

    public function test_passing_grade_defaults_to_70_and_follows_the_school_settings(): void
    {
        $rubric = $this->rubric('Trabajo Cotidiano', 100);
        $grade = $this->grade($rubric, 68);

        $this->assertSame(70.0, app(PassingGrade::class)->forSchool($this->school->id));
        $this->assertFalse($grade->isPassing());
        $this->assertSame('Reprobado', $grade->grade_status);

        SchoolSettings::create(['school_id' => $this->school->id, 'name' => 'Liceo', 'passing_grade' => 65]);

        $this->assertSame(65.0, app(PassingGrade::class)->forSchool($this->school->id));
        $this->assertTrue($grade->isPassing());
        $this->assertSame('Aprobado', $grade->grade_status);
    }

    public function test_admin_sets_the_passing_grade_in_the_school_settings(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);

        Livewire::test(SchoolSettingsPage::class)
            ->assertSet('data.passing_grade', PassingGrade::DEFAULT)
            ->set('data.name', 'Liceo de Prueba')
            ->set('data.passing_grade', 65)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('school_settings', ['school_id' => $this->school->id, 'passing_grade' => 65]);
    }

    public function test_teacher_components_use_the_school_passing_grade(): void
    {
        SchoolSettings::create(['school_id' => $this->school->id, 'name' => 'Liceo', 'passing_grade' => 65]);
        $this->actingAs($this->teacher);

        $this->saveComponents()
            // A tampered request can't set its own passing grade any more.
            ->set('data.passing_grade', 40)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(
            [65.0],
            EvaluationRubric::where('subject_id', $this->subject->id)->pluck('passing_grade')->map(fn ($value) => (float) $value)->unique()->values()->all(),
        );
    }

    // ── Components of semesters that already ended stay as they are ──

    public function test_saving_components_keeps_the_configuration_of_ended_semesters(): void
    {
        $ended = Semester::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->academicYear->id,
            'name' => 'Verano 2026', 'start_date' => '2026-02-01', 'end_date' => '2026-03-31',
        ]);
        $endedRubric = $this->rubric('Trabajo Cotidiano', 100, $ended);
        $this->actingAs($this->teacher);

        $this->saveComponents()->call('save')->assertHasNoErrors()->assertNotified('Componentes guardados');

        $this->assertEquals(100.0, (float) $endedRubric->fresh()->percentage);
        $this->assertSame(1, EvaluationRubric::where('semester_id', $ended->id)->count());
        $this->assertSame(4, EvaluationRubric::where('semester_id', $this->semester->id)->where('is_active', true)->count());
    }

    public function test_an_ended_semester_without_components_can_still_be_set_up(): void
    {
        $ended = Semester::create([
            'school_id' => $this->school->id, 'academic_year_id' => $this->academicYear->id,
            'name' => 'Verano 2026', 'start_date' => '2026-02-01', 'end_date' => '2026-03-31',
        ]);
        $this->actingAs($this->teacher);

        $this->saveComponents()->call('save')->assertHasNoErrors();

        $this->assertSame(4, EvaluationRubric::where('semester_id', $ended->id)->count());
    }

    // ── Attendance: justified tardies don't cancel, AJ isn't presence ──

    public function test_justified_tardies_do_not_cancel_unexcused_ones(): void
    {
        $this->attendance(['tardia_injustificada' => 3, 'tardia_justificada' => 3]);

        $this->assertSame(3, AttendanceRecord::getNetTardiasInjustificadas($this->student->id, $this->subject->id, $this->semester->id));
        $this->assertSame(1, AttendanceRecord::getAusenciasGeneradasPorTardias($this->student->id, $this->subject->id, $this->semester->id));
    }

    public function test_a_justified_absence_is_not_counted_as_present(): void
    {
        $record = $this->attendance(['lessons' => 4, 'ausencia_injustificada' => 1, 'ausencia_justificada' => 2]);

        $this->assertSame(1, $record->getPresente());
        $this->assertSame(0, AttendanceRecord::presentLessons(2, 0, 3, 0));
    }

    public function test_attendance_page_and_report_apply_the_new_rules(): void
    {
        $this->actingAs($this->teacher);
        $this->attendance(['date' => '2026-04-14', 'lessons' => 4, 'ausencia_justificada' => 2, 'tardia_injustificada' => 3, 'tardia_justificada' => 3]);

        Livewire::test(TakeAttendance::class)
            ->set('subjectId', $this->subject->id)
            ->set('date', '2026-04-14')
            ->assertSet("netTardias.{$this->student->id}", 3)
            ->tap(fn ($page) => $this->assertSame(2, $page->instance()->getPresente($this->student->id)));

        $report = Livewire::test(AttendanceReport::class)
            ->set('subjectId', $this->subject->id)
            ->set('semesterId', $this->semester->id);

        $row = collect($report->get('rows'))->firstWhere('name', 'Solano, Ana');
        $this->assertSame(2, $row['presente']);
        $this->assertSame(1, $row['ausencias_generadas']);
    }

    // ── Low-grade alert: final grade only, once, to every admin ──

    public function test_a_low_component_grade_alone_does_not_alert(): void
    {
        $cotidiano = $this->rubric('Trabajo Cotidiano', 60);
        $this->rubric('Pruebas', 40);

        $this->grade($cotidiano, 20);

        $this->assertSame(0, DatabaseNotification::count());
        $this->assertDatabaseCount('low_grade_alerts', 0);
    }

    public function test_a_complete_final_grade_below_passing_alerts_every_admin_once(): void
    {
        $otherSchoolAdmin = User::factory()->create(['school_id' => School::factory()->create()->id]);
        $otherSchoolAdmin->assignRole('admin');
        $linkedAdmin = User::factory()->create(['school_id' => $otherSchoolAdmin->school_id]);
        $linkedAdmin->assignRole('admin');
        $linkedAdmin->schools()->attach($this->school->id);

        $cotidiano = $this->rubric('Trabajo Cotidiano', 60);
        $pruebas = $this->rubric('Pruebas', 40);

        $this->grade($cotidiano, 50);
        $this->assertSame(0, DatabaseNotification::count());

        // 50 × 60 % + 60 × 40 % = 54 < 70
        $grade = $this->grade($pruebas, 60);

        $this->assertDatabaseHas('low_grade_alerts', ['student_id' => $this->student->id, 'subject_id' => $this->subject->id, 'final_grade' => 54]);
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame(1, $linkedAdmin->notifications()->count());
        $this->assertSame(0, $otherSchoolAdmin->notifications()->count());
        $this->assertStringContainsString('nota final 54', $this->admin->notifications()->first()->data['body']);

        $grade->update(['grade' => 55]);

        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_a_passing_final_grade_does_not_alert(): void
    {
        $this->grade($this->rubric('Trabajo Cotidiano', 100), 85);

        $this->assertSame(0, DatabaseNotification::count());
    }

    public function test_the_alert_uses_the_school_passing_grade(): void
    {
        SchoolSettings::create(['school_id' => $this->school->id, 'name' => 'Liceo', 'passing_grade' => 65]);

        $this->grade($this->rubric('Trabajo Cotidiano', 100), 66);

        $this->assertSame(0, DatabaseNotification::count());
    }

    // ── Helpers ──────────────────────────────────────────────────

    private function saveComponents()
    {
        return Livewire::test(ManageRubrics::class)
            ->set('data.academic_year_id', (string) $this->academicYear->id)
            ->set('data.subject_name', 'Matemáticas')
            ->set('data.section_course_ids', [(string) $this->course->id])
            ->set('data.trabajo_cotidiano', 40)
            ->set('data.tareas', 20)
            ->set('data.pruebas', 30)
            ->set('data.asistencia', 10)
            ->set('data.proyectos', 0);
    }

    private function rubric(string $name, float $percentage, ?Semester $semester = null): EvaluationRubric
    {
        return EvaluationRubric::create([
            'course_id' => $this->course->id, 'semester_id' => ($semester ?? $this->semester)->id, 'subject_id' => $this->subject->id,
            'name' => $name, 'percentage' => $percentage, 'passing_grade' => 70, 'sort_order' => 0,
        ]);
    }

    private function grade(EvaluationRubric $rubric, float $value): Grade
    {
        return Grade::create([
            'school_id' => $this->school->id, 'teacher_id' => $this->teacher->id,
            'student_id' => $this->student->id, 'subject_id' => $this->subject->id,
            'semester_id' => $rubric->semester_id, 'rubric_id' => $rubric->id,
            'grade' => $value, 'grade_date' => today(),
        ]);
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
