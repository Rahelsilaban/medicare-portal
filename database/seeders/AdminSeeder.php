<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrNew(['email' => 'admin@medicare.test']);

        $admin->forceFill([
            'name' => 'Admin Klinik',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'phone' => '081200000099',
            'email_verified_at' => now(),
        ])->save();
    }
}
