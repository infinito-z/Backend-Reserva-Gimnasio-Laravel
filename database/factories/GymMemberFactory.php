<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GymRole;
use App\Models\GymMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GymMember> */
class GymMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role' => GymRole::Member,
        ];
    }

    public function role(GymRole $role): static
    {
        return $this->state(['role' => $role]);
    }

    public function suspended(): static
    {
        return $this->state(['suspended_at' => now()]);
    }
}
