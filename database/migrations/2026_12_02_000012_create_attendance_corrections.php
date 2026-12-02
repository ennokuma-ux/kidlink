<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Stores correction proposals and decisions with one pending proposal per attendance row.
    public function up(): void
    {
        Schema::create('attendance_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendance')->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->enum('from_status', ['Present', 'Late', 'Absent', 'Excused']);
            $table->enum('to_status', ['Present', 'Late', 'Absent', 'Excused']);
            $table->time('from_arrival_time')->nullable();
            $table->time('to_arrival_time')->nullable();
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['attendance_id', 'id']);
            $table->index(['status', 'created_at', 'id']);
        });

        DB::statement("CREATE UNIQUE INDEX attendance_corrections_one_pending ON attendance_corrections (attendance_id) WHERE status = 'pending'");
        DB::statement("CREATE INDEX attendance_corrections_queue_idx ON attendance_corrections ((CASE WHEN status = 'pending' THEN 0 ELSE 1 END), created_at DESC, id DESC)");
    }

    // Removes the correction table and its indexes.
    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
    }
};
