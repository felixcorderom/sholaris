<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\School;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::first();

        $courses = [
            ['grade' => 'Sétimo',   'number' => 1, 'description' => 'Séptimo año, sección 1'],
            ['grade' => 'Sétimo',   'number' => 2, 'description' => 'Séptimo año, sección 2'],
            ['grade' => 'Octavo',   'number' => 1, 'description' => 'Octavo año, sección 1'],
            ['grade' => 'Octavo',   'number' => 2, 'description' => 'Octavo año, sección 2'],
            ['grade' => 'Noveno',   'number' => 1, 'description' => 'Noveno año, sección 1'],
            ['grade' => 'Noveno',   'number' => 2, 'description' => 'Noveno año, sección 2'],
            ['grade' => 'Décimo',   'number' => 1, 'description' => 'Décimo año, sección 1 - Ciencias'],
            ['grade' => 'Décimo',   'number' => 2, 'description' => 'Décimo año, sección 2 - Letras'],
            ['grade' => 'Undécimo', 'number' => 1, 'description' => 'Undécimo año, sección 1 - Ciencias'],
            ['grade' => 'Undécimo', 'number' => 2, 'description' => 'Undécimo año, sección 2 - Letras'],
        ];

        foreach ($courses as $courseData) {
            Course::firstOrCreate(
                [
                    'school_id' => $school?->id,
                    'grade' => $courseData['grade'],
                    'number' => $courseData['number'],
                ],
                $courseData
            );
        }
    }
}
