<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Aman dijalankan ulang: password yang sudah diganti tidak ditimpa.
        User::firstOrCreate(
            ['email' => 'admin@rajamotorbali.test'],
            ['name' => 'Admin', 'password' => 'rajamotor123'],
        );
    }
}
