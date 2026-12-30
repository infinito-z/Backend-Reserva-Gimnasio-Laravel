<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GymMember;
use App\Models\Membership;
use App\Models\MembershipPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Membership> */
class MembershipFactory extends Factory
{
    /** Por defecto, sin límites y vigente en cualquier fecha que use una prueba. */
    public function definition(): array
    {
        return [
            'user_id' => fn () => GymMember::factory()->create()->user_id,
            'membership_plan_id' => MembershipPlan::factory(),
            'starts_on' => '2000-01-01',
            'ends_on' => '2099-12-31',
        ];
    }
}
