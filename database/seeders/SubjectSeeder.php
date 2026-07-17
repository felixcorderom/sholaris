<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $teachers = User::role('teacher')->get();
        $school = School::first();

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
                Subject::create([
                    'name' => $subjectName,
                    'teacher_id' => $teacher->id,
                    'school_id' => $teacher->school_id ?? $school?->id,
                ]);
            }
        }
    }
}
