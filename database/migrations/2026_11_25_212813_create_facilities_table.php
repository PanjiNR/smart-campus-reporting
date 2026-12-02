<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migrasi lama (tidak dipakai).
 *
 * Tabel `facilities` sudah dibuat oleh
 * 2026_01_01_000001_create_master_data_tables dengan skema final
 * (`category_id`, `location_id`, `name`, `is_active`). Migrasi ini dulu
 * membuat ulang tabel yang sama dan menyebabkan error "relation already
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
