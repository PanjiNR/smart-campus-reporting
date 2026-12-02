<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 30)->unique();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('facility_id')->constrained('facilities')->restrictOnDelete();
            $table->foreignId('priority_id')->nullable()->constrained('priorities')->restrictOnDelete();
            $table->string('location_detail', 255);
            $table->text('description');
            $table->string('photo_path', 500);
            $table->string('photo_sha256', 64)->index();
            $table->string('status', 20)->default('pending');
            $table->string('idempotency_key', 100);
            $table->string('ai_check_status', 20)->default('dilewati');
            $table->unsignedTinyInteger('ai_retry_count')->default(0);
            $table->boolean('needs_review')->default(false)->index();
            $table->foreignId('suspected_parent_id')->nullable()->constrained('reports')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('reports')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['reporter_id', 'idempotency_key']);
        });

        $driver = DB::getDriverName();
        if (in_array($driver, ['pgsql', 'sqlite'], true)) {
            DB::statement("CREATE INDEX reports_active_facility_idx ON reports (facility_id) WHERE status IN ('pending', 'diproses')");
        }
        if ($driver === 'pgsql') {
            DB::statement("ALTER TABLE reports ADD CONSTRAINT reports_status_check CHECK (status IN ('pending', 'diproses', 'selesai', 'closed', 'digabung'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
