<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DoctorSeeder extends Seeder
{
    public function run(): void
    {
        $doctors = [
            [
                'name' => 'dr. Andi Pratama',
                'email' => 'andi@medicare.test',
                'specialization' => 'Umum',
            ],
            [
                'name' => 'dr. Sari Wulandari, Sp.A',
                'email' => 'sari@medicare.test',
                'specialization' => 'Anak',
            ],
            [
                'name' => 'drg. Budi Santoso',
                'email' => 'budi@medicare.test',
                'specialization' => 'Gigi',
            ],
        ];

        foreach ($doctors as $i => $data) {
            $specialization = Specialization::query()->firstOrCreate([
                'name' => $data['specialization'],
            ]);

            $user = User::query()->firstOrNew([
                'email' => $data['email'],
            ]);

            $user->forceFill([
                'name' => $data['name'],
                'password' => Hash::make('password'),
                'role' => 'doctor',
                'phone' => '0812000000'.($i + 1),
                'email_verified_at' => now(),
            ])->save();

            $doctor = Doctor::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'specialization_id' => $specialization->id,
                    'license_no' => sprintf('SIP-%06d', $i + 1),
                    'bio' => 'Dokter dummy untuk portofolio.',
                    'is_active' => true,
                ],
            );

            // Jadwal praktik Senin sampai Jumat.
            foreach (range(1, 5) as $day) {
                DoctorSchedule::query()->updateOrCreate(
                    [
                        'doctor_id' => $doctor->id,
                        'day_of_week' => $day,
                        'start_time' => '08:00:00',
                    ],
                    [
                        'end_time' => '12:00:00',
                        'slot_minutes' => 30,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
