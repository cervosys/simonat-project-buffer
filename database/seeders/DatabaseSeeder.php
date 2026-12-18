<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Admin
        User::create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => 'admin@simonat.com',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        // Akun Pembudidaya / User
        User::create([
            'name' => 'Lala',
            'username' => 'lala123',
            'email' => 'lala@simonat.com',
            'password' => Hash::make('lala123'),
            'role' => User::ROLE_USER,
            'is_active' => true,
        ]);
    }
}