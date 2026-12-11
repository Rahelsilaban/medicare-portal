<?php

namespace Database\Factories;

use App\Models\Specialization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Specialization>
 */
class SpecializationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Poli '.fake()->unique()->words(2, true),
        ];
    }
}
