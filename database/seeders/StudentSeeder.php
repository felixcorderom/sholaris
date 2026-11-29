<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(int $schoolId): void
    {
        $courses = Course::where('school_id', $schoolId)->get();

        $firstNames = [
            'Juan', 'María', 'Carlos', 'Ana', 'Pedro', 'Laura', 'José', 'Sofia',
            'Luis', 'Carmen', 'Diego', 'Valentina', 'Andrés', 'Isabella', 'Fernando',
            'Gabriela', 'Miguel', 'Daniela', 'Alejandro', 'Paula', 'Ricardo',
            'Andrea', 'Esteban', 'Camila', 'David', 'Mariana', 'Jorge', 'Lucía',
            'Manuel', 'Elena',
        ];

        $lastNames = [
            'Rodríguez', 'González', 'Hernández', 'López', 'Martínez', 'Ramírez',
            'Solano', 'Morales', 'Castro', 'Vargas', 'Jiménez', 'Rojas', 'Mora',
            'Hidalgo', 'Campos', 'Quesada', 'Chavarría', 'Soto', 'Arias', 'Monge',
        ];

        $parentNames = [
            'Roberto', 'Patricia', 'Fernando', 'Gloria', 'Ricardo', 'Silvia',
            'Alberto', 'Rosa', 'Guillermo', 'Teresa', 'Raúl', 'Norma', 'Óscar',
        ];

        foreach ($courses as $course) {
            // Re-running the seeder shouldn't pile on more random students
            // for a section that's already been seeded.
            if ($course->students()->exists()) {
                continue;
            }

            $studentCount = rand(15, 25);

            for ($i = 0; $i < $studentCount; $i++) {
                $firstName = $firstNames[array_rand($firstNames)];
                $lastName = $lastNames[array_rand($lastNames)];
                $parentName = $parentNames[array_rand($parentNames)].' '.$lastName;

                Student::create([
                    'school_id' => $course->school_id,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'date_of_birth' => now()->subYears(rand(12, 18))->subDays(rand(0, 365)),
                    'parent_name' => $parentName,
                    'parent_contact' => '+506 '.rand(8000, 8999).'-'.rand(1000, 9999),
                    'course_id' => $course->id,
                ]);
            }
        }
    }
}
