<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Migrasi lama (tidak dipakai).
 *
 * Tabel `feedback` sudah dibuat oleh
 * 2026_01_01_000003_create_report_workflow_tables dengan skema final
 * (`rating` + `review`). Migrasi ini dulu membuat tabel `feedbacks` (nama
 * berbeda) sehingga menimbulkan tabel ganda. Dibuat no-op.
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
