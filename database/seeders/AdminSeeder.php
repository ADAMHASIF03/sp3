<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('ADMIN_SEED_PASSWORD');

        if (blank($password)) {
            $this->command->error('ADMIN_SEED_PASSWORD is not set in .env. Skipping admin seed.');
            return;
        }

        if (strlen($password) < 12) {
            $this->command->error('ADMIN_SEED_PASSWORD must be at least 12 characters.');
            return;
        }

        User::updateOrCreate(
            ['email' => env('ADMIN_SEED_EMAIL', 'admin@uis.edu.my')],
            [
                'name'     => 'System Administrator',
                'password' => Hash::make($password),
                'role'     => 'Admin',
            ]
        );

        $this->command->info('Admin account seeded.');
    }
}
