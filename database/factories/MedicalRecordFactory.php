<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\MedicalRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalRecord>
 */
class MedicalRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory(),
            'patient_id' => fn (array $attributes) => Appointment::findOrFail($attributes['appointment_id'])->patient_id,
            'doctor_id' => fn (array $attributes) => Appointment::findOrFail($attributes['appointment_id'])->doctor_id,
            'diagnosis' => 'ISPA ringan',
            'icd10_code' => 'J06.9',
            'notes' => fake()->sentence(),
        ];
    }
}
