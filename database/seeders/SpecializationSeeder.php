<?php

namespace Database\Seeders;

use App\Models\Specialization;
use Illuminate\Database\Seeder;

class SpecializationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Umum', 'Anak', 'Gigi', 'Penyakit Dalam'] as $name) {
            Specialization::query()->firstOrCreate(['name' => $name]);
        }
    }
}
