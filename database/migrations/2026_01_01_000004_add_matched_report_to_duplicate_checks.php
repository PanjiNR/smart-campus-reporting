<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('duplicate_checks', function (Blueprint $table) {
            $table->foreignId('matched_report_id')
                ->nullable()
                ->after('report_id')
                ->constrained('reports')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('duplicate_checks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('matched_report_id');
        });
    }
};
