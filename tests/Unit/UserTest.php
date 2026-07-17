<?php

namespace Tests\Unit;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_correct_role_methods()
    {
        $role = Role::create(['name' => 'admin']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->assertTrue($user->isAdmin());
        $this->assertFalse($user->isTeacher());
        $this->assertFalse($user->isSuperAdmin());
    }

    public function test_user_belongs_to_a_school()
    {
        $school = School::factory()->create(['name' => 'Test School']);
        $user = User::factory()->create(['school_id' => $school->id]);

        $this->assertEquals('Test School', $user->school->name);
    }
}
