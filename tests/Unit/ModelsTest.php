<?php

namespace Tests\Unit;

use App\Models\Course;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class ModelsTest extends TestCase
{
    public function test_user_model_fillable(): void
    {
        $user = new User;
        $expected = [
            'name', 'email', 'password', 'school_id', 'phone', 'id_number',
            'province', 'canton', 'district', 'address', 'profile_photo_path',
            'bio', 'specialty', 'birth_place', 'birth_date', 'sex', 'nationality',
            'position', 'professional_group', 'academic_degree', 'colypro_member',
            'emergency_contact', 'diseases', 'treatment', 'union_memberships',
        ];
        $this->assertEquals($expected, $user->getFillable());
    }

    public function test_school_model_fillable(): void
    {
        $school = new School;
        $expected = [
            'name', 'regional_direction', 'province', 'canton', 'district',
            'address', 'director_name', 'assistant_director_name', 'phone',
            'email', 'logo_path',
        ];
        $this->assertEquals($expected, $school->getFillable());
    }

    public function test_course_model_fillable(): void
    {
        $course = new Course;
        $this->assertEquals(
            ['school_id', 'name', 'grade', 'number', 'advisor_id', 'description'],
            $course->getFillable()
        );
    }

    public function test_student_model_fillable(): void
    {
        $student = new Student;
        $this->assertEquals([
            'school_id', 'first_name', 'last_name', 'id_number', 'is_foreign', 'country_of_origin', 'date_of_birth',
            'parent_name', 'parent_contact', 'course_id', 'group', 'specialty',
        ], $student->getFillable());
    }

    public function test_subject_model_fillable(): void
    {
        $subject = new Subject;
        $this->assertEquals(
            ['school_id', 'course_id', 'name', 'teacher_id', 'lessons'],
            $subject->getFillable()
        );
    }

    public function test_school_has_users_method(): void
    {
        $this->assertTrue(method_exists(new School, 'users'));
    }

    public function test_school_has_teachers_method(): void
    {
        $this->assertTrue(method_exists(new School, 'teachers'));
    }

    public function test_user_has_courses_method(): void
    {
        $this->assertTrue(method_exists(new User, 'courses'));
    }

    public function test_course_has_teachers_method(): void
    {
        $this->assertTrue(method_exists(new Course, 'teachers'));
    }

    public function test_course_has_students_method(): void
    {
        $this->assertTrue(method_exists(new Course, 'students'));
    }
}
