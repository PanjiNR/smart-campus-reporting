<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::pluck('id', 'name');
        $superadminPassword = (string) config('smart_campus.superadmin.initial_password', 'Superadmin123!');
        $demoPassword = (string) config('smart_campus.demo.password', 'Password123!');

        $users = [
            [
                'username' => 'superadmin',
                'name' => 'Superadmin Kampus',
                'email' => 'superadmin@smartcampus.test',
                'password' => $superadminPassword,
                'role_id' => $roles['superadmin'],
            ],
            [
                'username' => 'sarpras',
                'name' => 'Pak Andri - Sarpras',
                'email' => 'sarpras@smartcampus.test',
                'password' => $demoPassword,
                'role_id' => $roles['sarpras'],
            ],
            [
                'username' => 'pelapor1',
                'name' => 'Rina Mahasiswa',
                'email' => 'rina@smartcampus.test',
                'password' => $demoPassword,
                'role_id' => $roles['pelapor'],
            ],
            [
                'username' => 'pelapor2',
                'name' => 'Budi Mahasiswa',
                'email' => 'budi@smartcampus.test',
                'password' => $demoPassword,
                'role_id' => $roles['pelapor'],
            ],
        ];

        foreach ($users as $user) {
            User::firstOrCreate(
                ['username' => $user['username']],
                [
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'password' => Hash::make($user['password']),
                    'role_id' => $user['role_id'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
