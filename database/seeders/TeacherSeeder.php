<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;

class TeacherSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::first();

        $teachers = [
            ['name' => 'Carlos Ramírez Morales', 'email' => 'carlos.ramirez@ctpheredia.edu.cr', 'id_number' => '112345678', 'phone' => '8765-4321', 'specialty' => 'Matemáticas'],
            ['name' => 'María Fernández López', 'email' => 'maria.fernandez@ctpheredia.edu.cr', 'id_number' => '123456789', 'phone' => '8876-5432', 'specialty' => 'Ciencias'],
            ['name' => 'José Gutiérrez Herrera', 'email' => 'jose.gutierrez@ctpheredia.edu.cr', 'id_number' => '134567890', 'phone' => '8987-6543', 'specialty' => 'Español'],
            ['name' => 'Ana Rodríguez Solano', 'email' => 'ana.rodriguez@ctpheredia.edu.cr', 'id_number' => '145678901', 'phone' => '8654-3210', 'specialty' => 'Historia'],
            ['name' => 'Pedro Sánchez Vega', 'email' => 'pedro.sanchez@ctpheredia.edu.cr', 'id_number' => '156789012', 'phone' => '8543-2109', 'specialty' => 'Educación Física'],
        ];

        foreach ($teachers as $teacher) {
            $user = User::firstOrCreate(['email' => $teacher['email']], [
                'name' => $teacher['name'],
                'id_number' => $teacher['id_number'],
                'phone' => $teacher['phone'],
                'specialty' => $teacher['specialty'],
                'password' => bcrypt('password'),
                'school_id' => $school?->id,
            ]);
            $user->assignRole('teacher');

            if ($school) {
                $user->schools()->syncWithoutDetaching([$school->id]);
            }
        }
    }
}
