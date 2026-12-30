<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\GymMember;
use App\Models\Space;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Booking> */
class BookingFactory extends Factory
{
    public function definition(): array
    {
        $startsAt = now()->addDay()->startOfHour();

        return [
            'space_id' => Space::factory(),
            'user_id' => fn () => GymMember::factory()->create()->user_id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'status' => BookingStatus::Confirmed,
        ];
    }
}
