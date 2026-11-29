<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SchoolInstallationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_creates_roles_without_demo_accounts_or_schools(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('roles', ['name' => 'super_admin']);
        $this->assertDatabaseEmpty('users');
        $this->assertDatabaseEmpty('schools');
    }

    public function test_create_admin_links_the_account_to_a_school(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->artisan('scholaris:create-admin')
            ->expectsQuestion('Nombre', 'Ana Solís')
            ->expectsQuestion('Correo electrónico', 'ana@example.test')
            ->expectsQuestion('Número de identificación', '900000004')
            ->expectsQuestion('Nombre del centro educativo', 'Centro de Prueba')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'Frase temporal de prueba 404')
            ->assertSuccessful();

        $admin = User::where('email', 'ana@example.test')->firstOrFail();

        $this->assertTrue($admin->hasRole('super_admin'));
        $this->assertTrue(Hash::check('Frase temporal de prueba 404', $admin->password));
        $this->assertSame('Centro de Prueba', $admin->school->name);
    }
}
