<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolFactory extends Factory
{
    protected $model = School::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company().' School',
            'regional_direction' => fake()->word(),
            'province' => fake()->word(),
            'canton' => fake()->word(),
            'district' => fake()->word(),
            'address' => fake()->address(),
            'director_name' => fake()->name(),
            'assistant_director_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->companyEmail(),
        ];
    }
}
