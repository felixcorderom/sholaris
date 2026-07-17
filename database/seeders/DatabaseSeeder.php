<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => 'manage_schools', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_users', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_courses', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_students', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_grades', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage_attendances', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'view_reports', 'guard_name' => 'web']);

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdmin->givePermissionTo(Permission::all());

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->givePermissionTo(['manage_users', 'manage_courses', 'manage_students', 'manage_grades', 'manage_attendances', 'view_reports']);

        $teacher = Role::firstOrCreate(['name' => 'teacher']);
        $teacher->givePermissionTo(['manage_grades', 'manage_attendances', 'view_reports']);

        Role::firstOrCreate(['name' => 'student']);
        Role::firstOrCreate(['name' => 'parent']);

        $school = School::firstOrCreate([
            'name' => 'COLEGIO TÉCNICO PROFESIONAL DE HEREDIA',
            'regional_direction' => 'Dirección Regional de Heredia',
            'province' => 'Heredia',
            'canton' => 'Heredia',
            'district' => 'Barreal',
            'address' => 'Heredia, Barreal, frente al Parque Central',
            'phone' => '2234-5567',
            'email' => 'ctpheredia@ministeriodoe.ucr.ac.cr',
        ]);

        $adminUser = User::firstOrCreate([
            'email' => 'admin@scholaris.com',
        ], [
            'name' => 'Félix Paulino Cordero Murillo',
            'id_number' => '701670662',
            'password' => bcrypt('password'),
            'school_id' => $school->id,
        ]);
        $adminUser->assignRole('super_admin');

        // Default academic year and semesters for the school
        $academicYear2025 = AcademicYear::firstOrCreate(
            ['school_id' => $school->id, 'name' => '2025'],
            ['start_date' => '2025-02-03', 'end_date' => '2025-11-28', 'is_active' => true]
        );

        $semester1 = Semester::firstOrCreate(
            ['school_id' => $school->id, 'name' => 'I Semestre 2025'],
            ['academic_year_id' => $academicYear2025->id, 'start_date' => '2025-02-03', 'end_date' => '2025-06-27', 'is_active' => false]
        );
        $semester1->academic_year_id ?: $semester1->update(['academic_year_id' => $academicYear2025->id]);

        $semester2 = Semester::firstOrCreate(
            ['school_id' => $school->id, 'name' => 'II Semestre 2025'],
            ['academic_year_id' => $academicYear2025->id, 'start_date' => '2025-07-14', 'end_date' => '2025-11-28', 'is_active' => true]
        );
        $semester2->academic_year_id ?: $semester2->update(['academic_year_id' => $academicYear2025->id]);

        $this->call([
            TeacherSeeder::class,
            CourseSeeder::class,
            SubjectSeeder::class,
            StudentSeeder::class,
        ]);
    }
}
