<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MultiSchoolSecurityTest extends TestCase
{
    use RefreshDatabase;

    private School $schoolA;

    private School $schoolB;

    private User $admin;

    private Course $courseA;

    private Course $courseB;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'teacher', 'student', 'super_admin'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $this->schoolA = School::factory()->create();
        $this->schoolB = School::factory()->create();
        $this->admin = User::factory()->create(['school_id' => $this->schoolA->id]);
        $this->admin->assignRole('admin');
        $this->courseA = Course::factory()->create(['school_id' => $this->schoolA->id]);
        $this->courseB = Course::factory()->create(['school_id' => $this->schoolB->id]);
    }

    public function test_students_api_only_returns_current_school_students(): void
    {
        $studentA = Student::factory()->create(['school_id' => $this->schoolA->id, 'course_id' => $this->courseA->id]);
        $studentB = Student::factory()->create(['school_id' => $this->schoolB->id, 'course_id' => $this->courseB->id]);

        $response = $this->actingAs($this->admin, 'sanctum')->getJson('/api/students');
        $response->assertOk();

        $ids = collect($response->json('data.data'))->pluck('id');

        $this->assertTrue($ids->contains($studentA->id));
        $this->assertFalse($ids->contains($studentB->id));
    }

    public function test_student_cannot_be_assigned_to_course_from_another_school(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/students', [
                'first_name' => 'Cross',
                'last_name' => 'School',
                'course_id' => $this->courseB->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('course_id');
    }

    public function test_stats_are_scoped_to_current_school(): void
    {
        Student::factory()->create(['school_id' => $this->schoolA->id, 'course_id' => $this->courseA->id]);
        Student::factory()->count(2)->create(['school_id' => $this->schoolB->id, 'course_id' => $this->courseB->id]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('data.students', 1)
            ->assertJsonPath('data.courses', 1);
    }

    public function test_teacher_endpoint_rejects_non_teacher_user(): void
    {
        $otherAdmin = User::factory()->create(['school_id' => $this->schoolA->id]);
        $otherAdmin->assignRole('admin');

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/teachers/'.$otherAdmin->id)
            ->assertNotFound();
    }

    public function test_api_can_select_an_authorized_school_with_header(): void
    {
        $this->admin->schools()->attach($this->schoolB);
        Student::factory()->create(['school_id' => $this->schoolB->id, 'course_id' => $this->courseB->id]);

        $this->actingAs($this->admin, 'sanctum')
            ->withHeader('X-School-ID', (string) $this->schoolB->id)
            ->getJson('/api/stats')
            ->assertOk()
            ->assertJsonPath('data.students', 1)
            ->assertJsonPath('data.courses', 1);
    }

    public function test_api_rejects_unauthorized_school_header(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->withHeader('X-School-ID', (string) $this->schoolB->id)
            ->getJson('/api/stats')
            ->assertForbidden();
    }

    public function test_user_can_create_api_token(): void
    {
        $this->postJson('/api/token', [
            'id_number' => $this->admin->id_number,
            'password' => 'password',
            'device_name' => 'tests',
        ])
            ->assertCreated()
            ->assertJsonStructure(['token']);
    }
}
