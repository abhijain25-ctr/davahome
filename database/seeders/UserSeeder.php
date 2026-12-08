<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin User
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'System Admin',
                'email' => 'admin@davahome.com',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '+91 9876543210',
                'status' => 'active',
            ]
        );

        // Pharmacist User
        User::updateOrCreate(
            ['username' => 'pharmacist'],
            [
                'name' => 'Lead Pharmacist',
                'email' => 'pharmacist@davahome.com',
                'password' => Hash::make('password'),
                'role' => 'pharmacist',
                'phone' => '+91 9876543211',
                'status' => 'active',
            ]
        );

        // Store Manager User
        User::updateOrCreate(
            ['username' => 'manager'],
            [
                'name' => 'Store Manager',
                'email' => 'manager@davahome.com',
                'password' => Hash::make('password'),
                'role' => 'manager',
                'phone' => '+91 9876543212',
                'status' => 'active',
            ]
        );
    }
}
