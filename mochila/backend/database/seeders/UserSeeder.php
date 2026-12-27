<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Usuario Admin
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrador',
                'email' => 'admin@example.com',
                'password' => Hash::make('pass123'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['administrador']);

        // Usuario Moderador
        $moderator = User::updateOrCreate(
            ['email' => 'moderator@example.com'],
            [
                'name' => 'Moderador',
                'email' => 'moderator@example.com',
                'password' => Hash::make('pass123'),
                'role' => 'moderator',
                'email_verified_at' => now(),
            ]
        );
        $moderator->syncRoles(['moderador']);

        // Usuario Normal
        $client = User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Usuario',
                'email' => 'user@example.com',
                'password' => Hash::make('pass123'),
                'role' => 'client',
                'email_verified_at' => now(),
            ]
        );
        $client->syncRoles(['cliente']);
    }
}