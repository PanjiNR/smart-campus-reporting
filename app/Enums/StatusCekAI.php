<?php

namespace App\Enums;

enum StatusCekAI: string
{
    case Selesai = 'selesai';
    case Gagal = 'gagal';
    case Dilewati = 'dilewati';

    public function label(): string
    {
        return match ($this) {
            self::Selesai => 'Selesai',
            self::Gagal => 'Gagal',
            self::Dilewati => 'Dilewati',
        };
    }
}
