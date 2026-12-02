<?php

namespace Tests\Feature;

use App\Livewire\SelectSchool;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_the_selected_school_and_rejects_an_unassigned_school(): void
    {
        Role::create(['name' => 'admin']);
        $home = School::factory()->create(['name' => 'Centro principal']);
        $other = School::factory()->create(['name' => 'Centro seleccionado']);
        $unassigned = School::factory()->create(['name' => 'Centro sin acceso']);
        $home->settings()->create(['name' => 'Membrete principal']);
        $other->settings()->create(['name' => 'Membrete seleccionado']);
        $admin = User::factory()->create(['school_id' => $home->id]);
        $admin->assignRole('admin');
        $admin->schools()->attach($other);

        $this->actingAs($admin);

        Livewire::test(SelectSchool::class, ['panel' => 'admin'])
            ->assertSee('Centro principal')
            ->assertSee('Centro seleccionado')
            ->assertDontSee('Centro sin acceso')
            ->call('switchSchool', $other->id)
            ->assertRedirect('/admin');

        $this->withSession(['active_school_id' => $other->id])
            ->get('/admin')
            ->assertOk()
            ->assertSee('Membrete seleccionado')
            ->assertDontSee('Membrete principal');

        Livewire::test(SelectSchool::class, ['panel' => 'admin'])
            ->call('switchSchool', $unassigned->id)
            ->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_access_admin_panel()
    {
        $response = $this->get('/admin');
        $response->assertStatus(302); // Redirect to login
    }

    public function test_admin_can_access_admin_panel()
    {
        Role::create(['name' => 'admin']);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin);

        $response = $this->get('/admin');
        $response->assertStatus(200);
    }
}
