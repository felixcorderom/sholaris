<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    public function run(int $schoolId): void
    {
        $teachers = User::role('teacher')->where('school_id', $schoolId)->get();

        $courses = Course::where('school_id', $schoolId)->get();

        $subjects = [
            'Matemáticas',
            'Español',
            'Ciencias',
            'Estudios Sociales',
            'Inglés',
            'Educación Física',
            'Biología',
            'Química',
            'Física',
            'Historia',
            'Geografía',
            'Cívica',
            'Informática',
            'Artes Plásticas',
            'Música',
        ];

        foreach ($teachers as $teacher) {
            // Re-running the seeder shouldn't pile on more random subjects
            // for a teacher that's already been assigned some.
            if (Subject::where('teacher_id', $teacher->id)->exists()) {
                continue;
            }

            $subjectCount = rand(2, 4);
            $assignedSubjects = collect($subjects)->shuffle()->take($subjectCount);

            foreach ($assignedSubjects as $subjectName) {
                $course = $courses->random();
                $teacher->courses()->syncWithoutDetaching([$course->id]);

                Subject::create([
                    'name' => $subjectName,
                    'teacher_id' => $teacher->id,
                    'school_id' => $schoolId,
                    'course_id' => $course->id,
                ]);
            }
        }
    }
}
