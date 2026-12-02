<?php

namespace App\Enums;

enum RoleNama: string
{
    case Pelapor = 'pelapor';
    case Sarpras = 'sarpras';
    case Superadmin = 'superadmin';

    public function label(): string
    {
        return match ($this) {
            self::Pelapor => 'Pelapor',
            self::Sarpras => 'Petugas Sarpras',
            self::Superadmin => 'Superadmin',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Pelapor => 'pelapor.dashboard',
            self::Sarpras => 'sarpras.dashboard',
            self::Superadmin => 'superadmin.dashboard',
        };
    }
}
