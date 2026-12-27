<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SpaceType;
use App\Models\Space;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Space> */
class SpaceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Sala '.fake()->unique()->numberBetween(1, 100000),
            'description' => 'Sala de prueba',
            'capacity' => 10,
            'type' => SpaceType::GymArea,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
