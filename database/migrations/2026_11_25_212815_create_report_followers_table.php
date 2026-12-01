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
    Schema::create('report_followers', function (Blueprint $table) {
        $table->id();
        $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
        $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
        $table->timestamps();

        // Mencegah 1 user menekan tombol "Ikut Pantau" berkali-kali pada laporan yang sama
        $table->unique(['report_id', 'user_id']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_followers');
    }
};
