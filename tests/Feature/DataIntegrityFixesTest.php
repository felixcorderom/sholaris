<?php

namespace Tests\Feature;

use App\Events\TeacherCreated;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\TeacherResource\Pages\CreateTeacher;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Livewire\Component;
use Livewire\Livewire;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DataIntegrityFixesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'teacher', 'student', 'super_admin'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->school = School::factory()->create();
        $this->admin = User::factory()->create(['school_id' => $this->school->id]);
        $this->admin->assignRole('admin');
    }

    // ── 1. Semester names repeat every academic year ─────────────

    public function test_same_semester_name_can_exist_in_two_academic_years(): void
    {
        foreach (['2026', '2027'] as $year) {
            $academicYear = AcademicYear::create([
                'school_id' => $this->school->id,
                'name' => $year,
                'start_date' => "{$year}-02-01",
                'end_date' => "{$year}-12-15",
            ]);

            Semester::create([
                'school_id' => $this->school->id,
                'academic_year_id' => $academicYear->id,
                'name' => 'I Semestre',
                'start_date' => "{$year}-02-01",
                'end_date' => "{$year}-07-01",
            ]);
        }

        $this->assertSame(2, Semester::where('name', 'I Semestre')->count());
    }

    public function test_semester_name_is_still_unique_within_one_academic_year(): void
    {
        $academicYear = AcademicYear::create([
            'school_id' => $this->school->id,
            'name' => '2026',
            'start_date' => '2026-02-01',
            'end_date' => '2026-12-15',
        ]);

        $attributes = [
            'school_id' => $this->school->id,
            'academic_year_id' => $academicYear->id,
            'name' => 'I Semestre',
            'start_date' => '2026-02-01',
            'end_date' => '2026-07-01',
        ];

        Semester::create($attributes);

        $this->expectException(UniqueConstraintViolationException::class);
        Semester::create($attributes);
    }

    // ── 2 & 3. id_number / email uniqueness ──────────────────────

    public function test_two_users_cannot_share_an_id_number(): void
    {
        User::factory()->create(['id_number' => '112345678']);

        $this->expectException(UniqueConstraintViolationException::class);
        User::factory()->create(['id_number' => '112345678']);
    }

    public function test_teacher_form_requires_id_number_and_initial_password(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateTeacher::class)
            ->fillForm(['name' => 'Laura Mora Vargas', 'email' => 'laura.mora@mep.go.cr'])
            ->call('create')
            ->assertHasFormErrors(['id_number' => 'required', 'password' => 'required']);
    }

    public function test_teacher_form_rejects_email_and_id_number_of_a_deleted_teacher_instead_of_crashing(): void
    {
        $deleted = User::factory()->create([
            'school_id' => $this->school->id,
            'email' => 'laura.mora@mep.go.cr',
            'id_number' => '305550123',
        ]);
        $deleted->assignRole('teacher');
        $deleted->delete();

        $this->actingAs($this->admin);

        Livewire::test(CreateTeacher::class)
            ->fillForm([
                'name' => 'Laura Mora Vargas',
                'email' => 'laura.mora@mep.go.cr',
                'id_number' => '305550123',
                'password' => 'una-contraseña-segura',
            ])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique', 'id_number' => 'unique']);
    }

    public function test_api_requires_id_number_to_create_a_teacher(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/teachers', [
                'name' => 'Laura Mora Vargas',
                'email' => 'laura.mora@mep.go.cr',
                'password' => 'una-contraseña-segura',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id_number');
    }

    public function test_api_created_teacher_is_enrolled_in_the_school_pivot(): void
    {
        Event::fake([TeacherCreated::class]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/teachers', [
                'name' => 'Laura Mora Vargas',
                'email' => 'laura.mora@mep.go.cr',
                'id_number' => '305550123',
                'password' => 'una-contraseña-segura',
            ])
            ->assertCreated();

        $teacher = User::findOrFail($response->json('data.id'));

        $this->assertTrue($teacher->isTeacher());
        $this->assertSame($this->school->id, $teacher->school_id);
        $this->assertTrue($teacher->schools()->whereKey($this->school->id)->exists());

        Event::assertDispatchedTimes(TeacherCreated::class, 1);
        Event::assertDispatched(TeacherCreated::class, fn (TeacherCreated $event) => $event->teacher->is($teacher));
    }

    public function test_api_does_not_dispatch_teacher_created_when_validation_fails(): void
    {
        Event::fake([TeacherCreated::class]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/teachers', ['name' => 'Sin datos'])
            ->assertUnprocessable();

        Event::assertNotDispatched(TeacherCreated::class);
    }

    // ── 4. Business-rule violations are not 500s ─────────────────

    public function test_business_rule_in_a_livewire_action_becomes_a_notification(): void
    {
        Livewire::test(ThrowsBusinessRule::class)
            ->call('save')
            ->assertNotified('No se pudo guardar');
    }

    public function test_other_exceptions_in_livewire_still_propagate(): void
    {
        $this->expectException(RuntimeException::class);

        Livewire::test(ThrowsBusinessRule::class)->call('crash');
    }

    public function test_business_rule_in_a_json_request_is_a_422(): void
    {
        Route::post('/_test/business-rule', fn () => throw new BusinessRuleException('Regla rota.'));

        $this->postJson('/_test/business-rule')
            ->assertUnprocessable()
            ->assertJson(['message' => 'Regla rota.']);
    }

    public function test_model_rules_still_are_domain_exceptions_for_existing_catch_blocks(): void
    {
        $this->assertInstanceOf(\DomainException::class, new BusinessRuleException('x'));
    }
}

class ThrowsBusinessRule extends Component
{
    public function save(): void
    {
        throw new BusinessRuleException('La identificación debe tener 9 dígitos.');
    }

    public function crash(): void
    {
        throw new RuntimeException('Fallo inesperado');
    }

    public function render(): string
    {
        return '<div></div>';
    }
}
