<?php

namespace Tests\Feature;

use App\Filament\Resources\StudentResource\Pages\CreateStudent;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentFormNationalityTest extends TestCase
{
    use RefreshDatabase;

    public function test_country_of_origin_field_appears_when_extranjero_selected(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $school = School::factory()->create();
        $admin = User::factory()->create(['school_id' => $school->id]);
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $component = Livewire::test(CreateStudent::class);

        // Costarricense por defecto: no debería ser requerido
        $component->assertFormFieldIsHidden('country_of_origin');

        $component->set('data.is_foreign', true);

        $component->assertFormFieldIsVisible('country_of_origin');
    }
}
