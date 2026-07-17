<?php

namespace Tests\Unit;

use App\Models\Course;
use App\Models\School;
use App\Models\Student;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StudentNationalityTest extends TestCase
{
    use RefreshDatabase;

    public function test_costarricense_student_requires_9_digit_id_number(): void
    {
        $school = School::factory()->create();
        $course = Course::factory()->create(['school_id' => $school->id]);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('9 dígitos');

        Student::create([
            'school_id' => $school->id,
            'course_id' => $course->id,
            'first_name' => 'Juan',
            'last_name' => 'Pérez',
            'id_number' => '12345', // only 5 digits
            'is_foreign' => false,
        ]);
    }

    public function test_costarricense_student_with_valid_9_digit_id_number_saves(): void
    {
        $school = School::factory()->create();
        $course = Course::factory()->create(['school_id' => $school->id]);

        $student = Student::create([
            'school_id' => $school->id,
            'course_id' => $course->id,
            'first_name' => 'Juan',
            'last_name' => 'Pérez',
            'id_number' => '402860804',
            'is_foreign' => false,
        ]);

        $this->assertNotNull($student->id);
    }

    public function test_foreign_student_requires_country_of_origin(): void
    {
        $school = School::factory()->create();
        $course = Course::factory()->create(['school_id' => $school->id]);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('país de procedencia');

        Student::create([
            'school_id' => $school->id,
            'course_id' => $course->id,
            'first_name' => 'María',
            'last_name' => 'González',
            'id_number' => '155812345678',
            'is_foreign' => true,
            'country_of_origin' => null,
        ]);
    }

    public function test_foreign_student_with_non_9_digit_dimex_saves_fine(): void
    {
        $school = School::factory()->create();
        $course = Course::factory()->create(['school_id' => $school->id]);

        $student = Student::create([
            'school_id' => $school->id,
            'course_id' => $course->id,
            'first_name' => 'María',
            'last_name' => 'González',
            'id_number' => '155812345678', // 12-digit DIMEX, not 9
            'is_foreign' => true,
            'country_of_origin' => 'Nicaragua',
        ]);

        $this->assertNotNull($student->id);
    }
}
