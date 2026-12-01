<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('reports', function (Blueprint $table) {
        $table->id();
        $table->string('ticket_code')->unique(); // Contoh: LAP-2026-001
        $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
        $table->foreignId('facility_id')->constrained('facilities')->restrictOnDelete();
        $table->text('description');
        $table->string('photo_path')->nullable();
        $table->enum('priority', ['rendah', 'sedang', 'tinggi', 'darurat'])->nullable();
        $table->enum('status', ['pending', 'diproses', 'selesai', 'closed'])->default('pending');
        $table->timestamp('completed_at')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
