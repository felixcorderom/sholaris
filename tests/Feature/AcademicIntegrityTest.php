<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AcademicIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_attendance_record_rejects_cross_school_relations(): void
    {
        Role::create(['name' => 'teacher']);
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $courseA = Course::factory()->create(['school_id' => $schoolA->id]);
        $courseB = Course::factory()->create(['school_id' => $schoolB->id]);
        $teacher = User::factory()->create(['school_id' => $schoolA->id]);
        $teacher->assignRole('teacher');
        $subject = Subject::create([
            'school_id' => $schoolA->id,
            'course_id' => $courseA->id,
            'teacher_id' => $teacher->id,
            'name' => 'Matematica',
        ]);
        $student = Student::factory()->create(['school_id' => $schoolB->id, 'course_id' => $courseB->id]);

        $this->expectException(\DomainException::class);

        AttendanceRecord::create([
            'school_id' => $schoolA->id,
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'course_id' => $courseA->id,
            'student_id' => $student->id,
            'date' => now()->toDateString(),
            'lessons' => 1,
        ]);
    }

    public function test_attendance_changes_are_audited(): void
    {
        Role::create(['name' => 'teacher']);
        $school = School::factory()->create();
        $course = Course::factory()->create(['school_id' => $school->id]);
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');
        $subject = Subject::create([
            'school_id' => $school->id,
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'name' => 'Ciencias',
        ]);
        $student = Student::factory()->create(['school_id' => $school->id, 'course_id' => $course->id]);
        $semester = Semester::create([
            'school_id' => $school->id,
            'name' => 'I Semestre',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'is_active' => true,
        ]);

        $record = AttendanceRecord::create([
            'semester_id' => $semester->id,
            'school_id' => $school->id,
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'course_id' => $course->id,
            'student_id' => $student->id,
            'date' => now()->toDateString(),
            'lessons' => 2,
        ]);
        $record->update(['tardia_injustificada' => 1]);

        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => AttendanceRecord::class,
            'auditable_id' => $record->id,
            'action' => 'created',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => AttendanceRecord::class,
            'auditable_id' => $record->id,
            'action' => 'updated',
        ]);
        $this->assertSame(2, AuditLog::where('auditable_id', $record->id)->count());
    }
}
