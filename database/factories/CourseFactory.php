<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => fake()->randomElement(['1er', '2do', '3ro', '4to', '5to', '6to']).' '.fake()->randomElement(['A', 'B', 'C']),
            'grade' => fake()->numberBetween(1, 6),
            'number' => fake()->randomElement(['A', 'B', 'C']),
            'description' => fake()->sentence(),
        ];
    }
}
