<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            [
                'email' => 'admin@usfoundries.com',
                'name' => 'System Administrator',
                'first_name' => 'System',
                'last_name' => 'Administrator',
                'password' => 'admin@123',
                'role' => 'admin',
                'status' => 'active',
                'phone' => '+1 (555) 019-2834',
                'city' => 'Chicago',
                'country' => 'United States',
                'service' => 'Executive Management',
                'total_files' => 0,
                'email_verified_at' => now(),
            ]
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    ...$userData,
                    'password' => Hash::make($userData['password']),
                ]
            );
        }
    }
}