<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@taskmanager.com'],
            [
                'name'     => 'Super Admin',
                'password' => Hash::make('password'),
                'bio'      => 'System Administrator',
                'is_active'=> true,
            ]
        );
        $admin->assignRole('admin');

        // Demo users
        $members = [
            ['name' => 'Budi Santoso',    'email' => 'budi@example.com'],
            ['name' => 'Sari Dewi',       'email' => 'sari@example.com'],
            ['name' => 'Andi Wijaya',     'email' => 'andi@example.com'],
            ['name' => 'Nina Rahayu',     'email' => 'nina@example.com'],
            ['name' => 'Reza Firmansyah', 'email' => 'reza@example.com'],
        ];

        foreach ($members as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'     => $data['name'],
                    'password' => Hash::make('password'),
                    'is_active'=> true,
                ]
            );
            $user->assignRole('member');
        }
    }
}
