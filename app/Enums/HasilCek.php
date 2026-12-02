<?php

namespace App\Enums;

enum HasilCek: string
{
    case UNIK = 'UNIK';
    case DUPLIKAT_DUGAAN = 'DUPLIKAT_DUGAAN';
    case DUPLIKAT_TERKONFIRMASI = 'DUPLIKAT_TERKONFIRMASI';
    case CEK_AI_GAGAL = 'CEK_AI_GAGAL';

    public function label(): string
    {
        return match ($this) {
            self::UNIK => 'Unik',
            self::DUPLIKAT_DUGAAN => 'Dugaan Duplikat',
            self::DUPLIKAT_TERKONFIRMASI => 'Duplikat Terkonfirmasi',
            self::CEK_AI_GAGAL => 'Cek AI Gagal (Fail-Open)',
        };
    }
}
