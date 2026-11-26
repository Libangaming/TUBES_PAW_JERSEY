<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomDesignUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@telkom.ac.id'],
            [
                'name' => 'Admin Hoops & Threads',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'whatsapp_number' => '081234567890',
            ]
        );

        User::updateOrCreate(
            ['email' => 'customer@telkom.ac.id'],
            [
                'name' => 'Nabil Aditya',
                'password' => Hash::make('password123'),
                'role' => 'customer',
                'whatsapp_number' => '081298765432',
            ]
        );
    }
}