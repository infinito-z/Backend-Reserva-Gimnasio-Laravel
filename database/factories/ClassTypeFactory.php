<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Models\ClassType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClassType> */
class ClassTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Clase '.fake()->unique()->numberBetween(1, 100000),
            'duration_minutes' => 60,
            'difficulty' => Difficulty::Beginner,
        ];
    }
}
