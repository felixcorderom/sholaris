<?php

namespace Database\Seeders;

use App\Models\Teacher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TeacherPasswordsSeeder extends Seeder
{
    public function run(): void
    {
        $teachers = Teacher::whereNull('password')->get();

        foreach ($teachers as $teacher) {
            $teacher->update([
                'password' => Hash::make('password123'),
            ]);
        }

        $this->command->info("Contraseñas establecidas para {$teachers->count()} profesores.");
        $this->command->info('Contraseña por defecto: password123');
    }
}
