<?php

namespace Tests\Feature;

use App\Filament\Teacher\Pages\TakeAttendance;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\School;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TakeAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_save_all_reports_failed_rows_and_allows_retry(): void
    {
        [$subject, $first, $second] = $this->createRoster();

        $page = Livewire::test(TakeAttendance::class)
            ->set('subjectId', $subject->id)
            ->set('lessons', 2)
            ->set("records.{$first->id}.ausencia_injustificada", 1)
            ->set("records.{$first->id}.tardia_injustificada", 3)
            ->set("records.{$second->id}.ausencia_injustificada", 3);

        $page->call('saveAll')
            ->assertNotified('Guardado con errores')
            ->assertSee('Las ausencias y escapes no pueden superar las lecciones del día.')
            ->assertSet("fieldStatus.{$first->id}.ausencia_injustificada", 'saved')
            ->assertSet("fieldStatus.{$second->id}.ausencia_injustificada", 'error');

        $page->assertSet("netTardias.{$first->id}", 3);

        $record = AttendanceRecord::where('student_id', $first->id)->firstOrFail();
        $this->assertSame(2, $record->lessons);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => AttendanceRecord::class,
            'auditable_id' => $record->id,
            'action' => 'created',
        ]);
        $this->assertDatabaseMissing('attendance_records', ['student_id' => $second->id]);

        $page->set("records.{$second->id}.ausencia_injustificada", 2);

        DB::enableQueryLog();
        try {
            $page->call('saveAll');
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $page->assertNotified('Asistencia guardada');
        $this->assertCount(1, array_filter($queries, fn (array $entry): bool => str_contains(strtolower($entry['query']), 'sum(tardia_injustificada)')));

        $this->assertDatabaseHas('attendance_records', ['student_id' => $second->id, 'ausencia_injustificada' => 2]);
    }

    public function test_lesson_count_change_is_atomic_and_audited(): void
    {
        [$subject, $first, $second] = $this->createRoster();
        $page = Livewire::test(TakeAttendance::class)
            ->set('subjectId', $subject->id)
            ->set('lessons', 4)
            ->set("records.{$second->id}.ausencia_injustificada", 3)
            ->call('saveAll');

        $page->set('lessons', 2)
            ->assertSet('lessons', 4)
            ->assertNotified('No se cambió la cantidad de lecciones');

        $this->assertDatabaseMissing('attendance_records', ['subject_id' => $subject->id, 'lessons' => 2]);
        $this->assertDatabaseMissing('audit_logs', ['auditable_type' => AttendanceRecord::class, 'action' => 'updated']);

        $otherTab = Livewire::test(TakeAttendance::class)->set('subjectId', $subject->id);
        $page->set('lessons', 3);

        $otherTab->set("records.{$first->id}.ausencia_injustificada", 1)
            ->call('saveField', $first->id)
            ->assertSee('La cantidad de lecciones cambió.')
            ->assertSet("fieldStatus.{$first->id}.ausencia_injustificada", 'error');

        $this->assertDatabaseHas('attendance_records', [
            'student_id' => $first->id,
            'ausencia_injustificada' => 0,
        ]);

        foreach ([$first, $second] as $student) {
            $record = AttendanceRecord::where('student_id', $student->id)->firstOrFail();
            $this->assertSame(3, $record->lessons);
            $this->assertDatabaseHas('audit_logs', [
                'auditable_type' => AttendanceRecord::class,
                'auditable_id' => $record->id,
                'action' => 'updated',
            ]);
        }
    }

    private function createRoster(): array
    {
        Role::firstOrCreate(['name' => 'teacher']);
        $school = School::factory()->create();
        $teacher = User::factory()->create(['school_id' => $school->id]);
        $teacher->assignRole('teacher');
        $course = Course::factory()->create(['school_id' => $school->id]);
        // Attendance must belong to a semester that contains its date.
        Semester::create([
            'school_id' => $school->id,
            'name' => 'I Semestre',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'is_active' => true,
        ]);
        $subject = Subject::create([
            'name' => 'Matemáticas',
            'course_id' => $course->id,
            'school_id' => $school->id,
            'teacher_id' => $teacher->id,
        ]);
        [$first, $second] = Student::factory()->count(2)->create([
            'school_id' => $school->id,
            'course_id' => $course->id,
        ])->all();

        $this->actingAs($teacher);

        return [$subject, $first, $second];
    }
}
