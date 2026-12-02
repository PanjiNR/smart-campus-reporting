<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migrasi lama (tidak dipakai).
 *
 * Tabel `locations` sudah dibuat oleh
 * 2026_01_01_000001_create_master_data_tables dengan skema final
 * (kolom `name` + `building`). Migrasi ini dulu membuat ulang tabel yang sama
 * dan menyebabkan `php artisan migrate` gagal dengan error "relation already
 * exists". Dibuat no-op agar riwayat migrasi tetap aman.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Sengaja dikosongkan.
    }

    public function down(): void
    {
        // Sengaja dikosongkan.
    }
};
