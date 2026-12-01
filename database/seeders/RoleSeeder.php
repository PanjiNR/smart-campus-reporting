<?php

namespace Database\Seeders;

use App\Enums\RoleNama;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleNama::cases() as $role) {
            Role::firstOrCreate(
                ['name' => $role->value],
                ['level' => match ($role) {
                    RoleNama::Pelapor => 1,
                    RoleNama::Sarpras => 2,
                    RoleNama::Superadmin => 3,
                }],
            );
        }
    }
}
