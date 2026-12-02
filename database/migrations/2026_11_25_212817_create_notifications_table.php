<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migrasi lama (tidak dipakai).
 *
 * Tabel `notifications` sudah dibuat oleh
 * 2026_01_01_000003_create_report_workflow_tables dengan skema final
 * (notifikasi in-app + antrean email). Migrasi ini dulu membuat ulang tabel
 * yang sama (format Laravel Notifiable) dan menyebabkan error "relation
 * already exists". Dibuat no-op agar riwayat migrasi tetap aman.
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
