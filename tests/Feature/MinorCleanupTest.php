<?php

namespace Tests\Feature;

use App\Events\StudentCreated;
use App\Events\TeacherCreated;
use App\Filament\Teacher\Pages\Profile;
use App\Filament\Teacher\Pages\RegistroAcademico\Ampliacion;
use App\Filament\Teacher\Pages\RegistroAcademico\AmpliacionConducta;
use App\Filament\Teacher\Pages\RegistroAcademico\ComingSoonPage;
use App\Filament\Teacher\Pages\RegistroAcademico\EntregaTareas;
use App\Filament\Teacher\Pages\RegistroAcademico\ImportarRegistrosSea;
use App\Filament\Teacher\Pages\RegistroAcademico\IngresarNotaTraslado;
use App\Listeners\SendStudentWelcomeNotification;
use App\Listeners\SendTeacherWelcomeNotification;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MinorCleanupTest extends TestCase
{
    use RefreshDatabase;

    private const COMING_SOON = [
        Ampliacion::class,
        AmpliacionConducta::class,
        EntregaTareas::class,
        ImportarRegistrosSea::class,
        IngresarNotaTraslado::class,
    ];

    public function test_coming_soon_pages_are_out_of_the_menu_and_closed_by_url(): void
    {
        Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);
        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');
        $teacher->schools()->attach($school->id);

        Filament::setCurrentPanel(Filament::getPanel('teacher'));
        $this->actingAs($teacher);

        // The panel itself is open to this teacher; only the planned pages are closed.
        $this->get(Profile::getUrl())->assertOk();

        foreach (self::COMING_SOON as $page) {
            $this->assertTrue(is_subclass_of($page, ComingSoonPage::class), $page);
            $this->assertFalse($page::shouldRegisterNavigation(), $page);
            $this->get($page::getUrl())->assertForbidden();
        }
    }

    public function test_welcome_listeners_run_synchronously_and_log_no_personal_data(): void
    {
        $this->assertFalse(is_subclass_of(SendTeacherWelcomeNotification::class, ShouldQueue::class));
        $this->assertFalse(is_subclass_of(SendStudentWelcomeNotification::class, ShouldQueue::class));

        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id, 'name' => 'Laura Mena', 'email' => 'laura@example.com']);
        $student = Student::factory()->create(['school_id' => $school->id, 'first_name' => 'Pablo']);

        Log::spy();

        TeacherCreated::dispatch($teacher);
        StudentCreated::dispatch($student);

        Log::shouldHaveReceived('info')->with('Nuevo docente registrado', ['teacher_id' => $teacher->id, 'school_id' => $school->id])->once();
        Log::shouldHaveReceived('info')->withArgs(fn (string $message, array $context) => $message === 'Nuevo estudiante registrado'
            && $context['student_id'] === $student->id
            && ! in_array('Pablo', $context, true))->once();
    }
}
