<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Los datos de demostración requieren APP_ENV=local o testing.');
        }

        DB::transaction(function (): void {
            $this->call(DatabaseSeeder::class);

            $school = School::firstOrCreate(['name' => 'Centro Educativo de Demostración']);
            $admin = User::firstOrCreate(['email' => 'admin@scholaris.test'], [
                'name' => 'Administración de demostración',
                'id_number' => '900000001',
                'password' => 'password',
                'school_id' => $school->id,
            ]);

            if ($admin->school_id !== $school->id || $admin->id_number !== '900000001') {
                throw new RuntimeException('El correo de administración de demostración ya está en uso.');
            }

            $admin->assignRole('super_admin');

            $year = now()->year;
            $academicYear = AcademicYear::firstOrCreate(
                ['school_id' => $school->id, 'name' => (string) $year],
                ['start_date' => "$year-02-01", 'end_date' => "$year-11-30", 'is_active' => true],
            );

            Semester::firstOrCreate(
                ['school_id' => $school->id, 'name' => "I Semestre $year"],
                ['academic_year_id' => $academicYear->id, 'start_date' => "$year-02-01", 'end_date' => "$year-06-30", 'is_active' => false],
            );
            Semester::firstOrCreate(
                ['school_id' => $school->id, 'name' => "II Semestre $year"],
                ['academic_year_id' => $academicYear->id, 'start_date' => "$year-07-01", 'end_date' => "$year-11-30", 'is_active' => true],
            );

            foreach ([TeacherSeeder::class, CourseSeeder::class, SubjectSeeder::class, StudentSeeder::class] as $seeder) {
                $this->callWith($seeder, ['schoolId' => $school->id]);
            }
        });
    }
}
