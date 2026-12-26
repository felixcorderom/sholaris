<?php

namespace Tests\Feature;

use App\Filament\Imports\StudentImporter;
use App\Models\Course;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\StatsCache;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApiAndPerformanceFixesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private School $otherSchool;

    private User $admin;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'teacher', 'super_admin'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->school = School::factory()->create();
        $this->otherSchool = School::factory()->create();
        $this->admin = User::factory()->create(['school_id' => $this->school->id]);
        $this->admin->assignRole('admin');
        $this->course = Course::factory()->create(['school_id' => $this->school->id]);
    }

    // ── 1. Health data is encrypted at rest ──────────────────────

    public function test_teacher_health_data_is_stored_encrypted(): void
    {
        $teacher = User::factory()->create([
            'school_id' => $this->school->id,
            'diseases' => 'Asma',
            'treatment' => 'Inhalador',
        ]);

        $raw = DB::table('users')->where('id', $teacher->id)->first(['diseases', 'treatment']);

        $this->assertNotSame('Asma', $raw->diseases);
        $this->assertStringNotContainsString('Inhalador', $raw->treatment);
        $this->assertSame('Asma', $teacher->fresh()->diseases);
        $this->assertSame('Inhalador', $teacher->fresh()->treatment);
    }

    public function test_migration_encrypts_existing_plain_text_health_data(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        DB::table('users')->where('id', $teacher->id)->update(['diseases' => 'Diabetes', 'treatment' => null]);

        $migration = require database_path('migrations/2026_12_25_000001_encrypt_users_health_fields.php');
        $migration->up();
        $migration->up(); // already encrypted values are left alone

        $this->assertNotSame('Diabetes', DB::table('users')->where('id', $teacher->id)->value('diseases'));
        $this->assertSame('Diabetes', $teacher->fresh()->diseases);
        $this->assertNull($teacher->fresh()->treatment);
    }

    // ── 2. Students API filters personal data ────────────────────

    public function test_students_api_sends_personal_data_only_to_admins(): void
    {
        $student = Student::factory()->create([
            'school_id' => $this->school->id, 'course_id' => $this->course->id,
            'id_number' => '123456789', 'parent_contact' => '8888-8888',
        ]);
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');
        $teacher->courses()->attach($this->course, ['role' => 'teacher']);

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/students/'.$student->id)
            ->assertOk()
            ->assertJsonPath('data.id_number', '123456789')
            ->assertJsonPath('data.parent_contact', '8888-8888')
            ->assertJsonMissingPath('data.created_at');

        $this->actingAs($teacher, 'sanctum')->getJson('/api/students')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $student->id)
            ->assertJsonMissingPath('data.data.0.id_number')
            ->assertJsonMissingPath('data.data.0.parent_contact')
            ->assertJsonMissingPath('data.data.0.date_of_birth');
    }

    // ── 3. Teachers API: unlink instead of delete, password policy ──

    public function test_deleting_a_teacher_who_works_at_another_school_only_unlinks_them(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');
        $teacher->schools()->attach([$this->school->id, $this->otherSchool->id]);
        $here = Subject::create(['school_id' => $this->school->id, 'teacher_id' => $teacher->id, 'course_id' => $this->course->id, 'name' => 'Ciencias']);
        $otherCourse = Course::factory()->create(['school_id' => $this->otherSchool->id]);
        $there = Subject::create(['school_id' => $this->otherSchool->id, 'teacher_id' => $teacher->id, 'course_id' => $otherCourse->id, 'name' => 'Química']);

        $this->actingAs($this->admin, 'sanctum')->deleteJson('/api/teachers/'.$teacher->id)
            ->assertOk()
            ->assertJsonPath('message', 'Teacher removed from this school');

        $teacher->refresh();
        $this->assertFalse($teacher->trashed());
        $this->assertSame($this->otherSchool->id, $teacher->school_id);
        $this->assertSame([$this->otherSchool->id], $teacher->schools()->pluck('schools.id')->all());
        $this->assertNull($here->fresh()->teacher_id);
        $this->assertSame($teacher->id, $there->fresh()->teacher_id);
        $this->assertSame([$otherCourse->id], DB::table('course_user')->where('user_id', $teacher->id)->pluck('course_id')->all());
    }

    public function test_deleting_a_teacher_of_only_this_school_deletes_the_account(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');
        $teacher->schools()->attach($this->school->id);

        $this->actingAs($this->admin, 'sanctum')->deleteJson('/api/teachers/'.$teacher->id)
            ->assertOk()
            ->assertJsonPath('message', 'Teacher deleted successfully');

        $this->assertSoftDeleted($teacher);
    }

    public function test_teachers_api_requires_a_12_character_password(): void
    {
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/teachers', [
            'name' => 'Docente', 'email' => 'docente@example.com', 'id_number' => '111111111', 'password' => 'corta123',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    // ── 4. Student import keeps the school it started in ─────────

    public function test_student_import_uses_the_school_from_its_options_not_the_session(): void
    {
        $otherCourse = Course::factory()->create(['school_id' => $this->otherSchool->id, 'grade' => 7, 'number' => '1']);
        Course::factory()->create(['school_id' => $this->school->id, 'grade' => 7, 'number' => '1']);
        $import = Import::create([
            'user_id' => $this->admin->id, 'file_name' => 'e.csv', 'file_path' => 'e.csv',
            'importer' => StudentImporter::class, 'total_rows' => 1,
        ]);
        $columns = ['first_name' => 'n', 'last_name' => 'a', 'date_of_birth' => 'f', 'parent_name' => 't', 'parent_contact' => 'c', 'course_id' => 's'];

        // No user or session at all, like a queued job.
        (new StudentImporter($import, $columns, ['school_id' => $this->otherSchool->id]))([
            'n' => 'Luis', 'a' => 'Mora', 'f' => '2012-05-01', 't' => 'Ana Mora', 'c' => '8888-0000', 's' => $otherCourse->name,
        ]);

        $student = Student::where('first_name', 'Luis')->firstOrFail();
        $this->assertSame($this->otherSchool->id, $student->school_id);
        $this->assertSame($otherCourse->id, $student->course_id);
    }

    // ── 5. Case-insensitive search ───────────────────────────────

    public function test_api_search_ignores_letter_case(): void
    {
        Student::factory()->create(['school_id' => $this->school->id, 'first_name' => 'María', 'last_name' => 'Rojas']);
        $teacher = User::factory()->create(['school_id' => $this->school->id, 'name' => 'Carlos Vega']);
        $teacher->assignRole('teacher');

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/students?search=rOJAS')
            ->assertOk()->assertJsonCount(1, 'data.data');
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/teachers?search=carlos')
            ->assertOk()->assertJsonCount(1, 'data.data');
    }

    // ── 7. CurrentSchool remembers its answer ────────────────────

    public function test_current_school_queries_the_database_once_per_request(): void
    {
        $this->actingAs($this->admin);
        $current = app(CurrentSchool::class);
        $current->school();

        DB::enableQueryLog();
        foreach (range(1, 5) as $ignored) {
            $current->id();
            $current->requireId();
        }

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_current_school_does_not_mix_users(): void
    {
        $other = User::factory()->create(['school_id' => $this->otherSchool->id]);
        $current = app(CurrentSchool::class);

        $this->actingAs($this->admin);
        $this->assertSame($this->school->id, $current->id());

        session()->forget('active_school_id');
        $this->actingAs($other);
        $this->assertSame($this->otherSchool->id, $current->id());
    }

    // ── 8. Busting the stats cache is one write ──────────────────

    public function test_busting_the_stats_cache_runs_no_queries_and_invalidates_every_teacher(): void
    {
        $teacherKey = StatsCache::teacherKey(42, $this->school->id);
        Cache::put($teacherKey, ['subjects' => 9], now()->addMinutes(5));
        Cache::put(StatsCache::adminKey(null), ['students' => 9], now()->addMinutes(5));

        DB::enableQueryLog();
        StatsCache::bustSchool($this->school->id);
        $queries = DB::getQueryLog();

        $this->assertSame([], array_filter($queries, fn ($query) => ! str_contains($query['query'], 'cache')));
        $this->assertNotSame($teacherKey, StatsCache::teacherKey(42, $this->school->id));
        $this->assertFalse(Cache::has(StatsCache::teacherKey(42, $this->school->id)));
        $this->assertFalse(Cache::has(StatsCache::adminKey(null)));
    }
}
