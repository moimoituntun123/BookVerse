<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@bookverse.com'],
            [
                'name' => 'BookVerse Admin',
                'phone_number' => '0900000001',
                'address' => 'Hà Nội',
                'password' => Hash::make('Admin@123'),
                'role' => 3,
                'account_status' => 1,
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@bookverse.com'],
            [
                'name' => 'BookVerse Staff',
                'phone_number' => '0900000002',
                'address' => 'Hà Nội',
                'password' => 'Staff@123',
                'role' => 2,
                'account_status' => 1,
            ]
        );

        User::updateOrCreate(
            ['email' => 'customer@bookverse.com'],
            [
                'name' => 'BookVerse Customer',
                'phone_number' => '0900000003',
                'address' => 'Hà Nội',
                'password' => Hash::make('Customer@123'),
                'role' => 1,
                'account_status' => 1,
            ]
        );
    }
}
