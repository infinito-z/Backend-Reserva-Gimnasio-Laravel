<?php

namespace Database\Factories;

use App\Enums\GymRole;
use App\Models\ClassSchedule;
use App\Models\ClassType;
use App\Models\GymMember;
use App\Models\Space;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClassSchedule> */
class ClassScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'class_type_id' => ClassType::factory(),
            'space_id' => Space::factory(),
            'instructor_id' => fn () => GymMember::factory()->role(GymRole::Instructor)->create()->user_id,
            'weekday' => 1,
            'start_time' => '19:00',
            'duration_minutes' => 60,
            'capacity' => 10,
        ];
    }
}
