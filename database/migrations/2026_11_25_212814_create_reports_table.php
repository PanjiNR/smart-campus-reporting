<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migrasi lama (tidak dipakai).
 *
 * Tabel `reports` sudah dibuat oleh
 * 2026_01_01_000002_create_reports_table dengan skema final
 * (`ticket_no`, `reporter_id`, `status`, `needs_review`, dst). Migrasi ini
 * dulu membuat ulang tabel yang sama dan menyebabkan error "relation already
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
