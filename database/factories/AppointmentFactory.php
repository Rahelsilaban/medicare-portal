<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->toImmutable()->addDay()->setTime(8, 0);

        return [
            'patient_id' => Patient::factory(),
            'doctor_id' => Doctor::factory(),
            'slot_start' => $start,
            'slot_end' => $start->addMinutes(30),
            'slot_lock' => $start,
            'appointment_date' => $start->toDateString(),
            'status' => AppointmentStatus::Booked,
            'complaint' => fake()->sentence(),
        ];
    }
}