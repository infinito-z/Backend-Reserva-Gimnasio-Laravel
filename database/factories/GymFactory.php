<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Gym;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Gym> */
class GymFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 100000);

        return [
            'name' => "Gimnasio {$number}",
            'slug' => "gimnasio-{$number}",
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
