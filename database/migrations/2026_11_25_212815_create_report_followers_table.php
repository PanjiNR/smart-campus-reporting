<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migrasi lama (tidak dipakai).
 *
 * Fitur "ikuti laporan" sekarang ditangani tabel `report_subscriptions`
 * (lihat 2026_01_01_000005_create_report_subscriptions). Tabel
 * `report_followers` tidak dipakai oleh model/controller mana pun.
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
