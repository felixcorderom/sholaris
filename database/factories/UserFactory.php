<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'school_id' => School::factory(),
            'remember_token' => Str::random(10),
            'phone' => fake()->phoneNumber(),
            'id_number' => fake()->unique()->numerify('########'),
            'province' => fake()->word(),
            'canton' => fake()->word(),
            'district' => fake()->word(),
            'address' => fake()->address(),
            'bio' => fake()->sentence(),
            'specialty' => fake()->randomElement(['Matemáticas', 'Ciencias', 'Español', 'Historia', 'Inglés', 'Educación Física']),
        ];
    }

    public function teacher(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole('teacher'));
    }

    public function admin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole('admin'));
    }

    public function superAdmin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole('super_admin'));
    }

    public function student(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole('student'));
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
