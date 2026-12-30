<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DurationUnit;
use App\Models\MembershipPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MembershipPlan> */
class MembershipPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Plan '.fake()->unique()->numberBetween(1, 100000),
            'price_cents' => 12000,
            'duration_count' => 1,
            'duration_unit' => DurationUnit::Month,
        ];
    }
}
