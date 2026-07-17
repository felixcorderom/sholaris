<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ScholarisTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin',       'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'teacher',     'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'student',     'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        $this->school = School::create(['name' => 'Test School']);
        $this->admin = User::factory()->create(['school_id' => $this->school->id]);
        $this->admin->assignRole('admin');
    }

    public function test_home_redirects_to_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/admin');
    }

    public function test_school_can_be_created(): void
    {
        School::create(['name' => 'New Test School']);
        $this->assertDatabaseHas('schools', ['name' => 'New Test School']);
    }

    public function test_teacher_belongs_to_school(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');
        $teacher->schools()->attach($this->school);

        $this->assertInstanceOf(School::class, $teacher->school);
        $this->assertEquals($this->school->id, $teacher->school->id);
    }

    public function test_course_belongs_to_school(): void
    {
        $course = Course::create([
            'school_id' => $this->school->id,
            'name' => 'Test Course',
        ]);

        $this->assertInstanceOf(School::class, $course->school);
        $this->assertEquals($this->school->id, $course->school->id);
    }

    public function test_student_belongs_to_school_and_course(): void
    {
        $course = Course::create([
            'school_id' => $this->school->id,
            'name' => 'Test Course',
        ]);

        $student = Student::create([
            'school_id' => $this->school->id,
            'first_name' => 'Test',
            'last_name' => 'Student',
            'course_id' => $course->id,
        ]);

        $this->assertInstanceOf(School::class, $student->school);
        $this->assertInstanceOf(Course::class, $student->course);
    }

    public function test_subject_belongs_to_teacher_and_school(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');

        $subject = Subject::create([
            'school_id' => $this->school->id,
            'name' => 'Test Subject',
            'teacher_id' => $teacher->id,
        ]);

        $this->assertInstanceOf(User::class, $subject->teacher);
        $this->assertInstanceOf(School::class, $subject->school);
    }

    public function test_school_has_many_relationships(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');
        $teacher->schools()->attach($this->school);

        Course::create(['school_id' => $this->school->id, 'name' => 'Test Course']);

        $this->assertEquals(1, $this->school->teachers()->count());
        $this->assertEquals(1, $this->school->courses()->count());
    }

    public function test_teacher_has_many_subjects(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');

        Subject::create([
            'school_id' => $this->school->id,
            'name' => 'Test Subject',
            'teacher_id' => $teacher->id,
        ]);

        $this->assertEquals(1, $teacher->subjects()->count());
    }

    public function test_course_has_teachers_via_pivot(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');

        $course = Course::create(['school_id' => $this->school->id, 'name' => 'Test Course']);
        $course->users()->attach($teacher->id, ['role' => 'teacher']);

        $this->assertEquals(1, $course->teachers()->count());
    }

    public function test_soft_deletes_on_user(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');

        $teacher->delete();
        $this->assertSoftDeleted('users', ['id' => $teacher->id]);
    }

    public function test_soft_deletes_on_student(): void
    {
        $course = Course::create(['school_id' => $this->school->id, 'name' => 'Test Course']);

        $student = Student::create([
            'school_id' => $this->school->id,
            'first_name' => 'Test',
            'last_name' => 'Student',
            'course_id' => $course->id,
        ]);

        $student->delete();
        $this->assertSoftDeleted('students', ['id' => $student->id]);
    }

    public function test_user_belongs_to_school(): void
    {
        $user = User::factory()->create(['school_id' => $this->school->id]);

        $this->assertInstanceOf(School::class, $user->school);
        $this->assertEquals($this->school->id, $user->school->id);
    }

    public function test_teacher_course_relationship(): void
    {
        $teacher = User::factory()->create(['school_id' => $this->school->id]);
        $teacher->assignRole('teacher');

        $course = Course::create(['school_id' => $this->school->id, 'name' => 'Test Course']);
        $course->users()->attach($teacher->id, ['role' => 'teacher']);

        $this->assertEquals(1, $teacher->courses()->count());
        $this->assertEquals(1, $course->teachers()->count());
    }
}
