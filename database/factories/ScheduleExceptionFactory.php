<?php

namespace Database\Factories;

use App\Models\Doctor;
use App\Models\ScheduleException;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleException>
 */
class ScheduleExceptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(),
            'date' => now()->addWeek()->toDateString(),
            'reason' => 'Cuti',
        ];
    }
}
