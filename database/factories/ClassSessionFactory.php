<?php

namespace Database\Factories;

use App\Enums\ClassSessionStatus;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClassSession> */
class ClassSessionFactory extends Factory
{
    public function definition(): array
    {
        $startsAt = now()->toImmutable()->addDay()->startOfHour();
        $schedule = fn (array $attributes): ClassSchedule => ClassSchedule::whereKey($attributes['class_schedule_id'])->firstOrFail();

        return [
            // Terminado, para que solo exista la sesión que pide la prueba.
            'class_schedule_id' => ClassSchedule::factory()->state(['is_active' => false]),
            'class_type_id' => fn (array $attributes) => $schedule($attributes)->class_type_id,
            'space_id' => fn (array $attributes) => $schedule($attributes)->space_id,
            'instructor_id' => fn (array $attributes) => $schedule($attributes)->instructor_id,
            'local_date' => fn (array $attributes) => $attributes['starts_at']->toDateString(),
            'starts_at' => $startsAt,
            'ends_at' => fn (array $attributes) => $attributes['starts_at']->addHour(),
            'capacity' => 10,
            'status' => ClassSessionStatus::Scheduled,
        ];
    }
}
