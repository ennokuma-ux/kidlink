<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Records the original consent and the CDW decision for a parent photo upload.
    public function up(): void
    {
        Schema::create('child_photo_reviews',
            // Keeps upload and decision history when a child or account is archived.
            function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->index()->constrained()->restrictOnDelete();
                $table->foreignId('requested_by')->index()->constrained('users')->restrictOnDelete();
                $table->string('path')->nullable();
                $table->string('status')->index();
                $table->timestamp('consented_at');
                $table->foreignId('reviewed_by')->nullable()->index()->constrained('users')->restrictOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('reason')->nullable();
                $table->timestamps();
            });

        DB::statement("CREATE UNIQUE INDEX child_photo_one_pending ON child_photo_reviews (student_id) WHERE status = 'pending'");
    }

    // Drops the review table and its indexes while preserving active profile photos and consent.
    public function down(): void
    {
        Schema::dropIfExists('child_photo_reviews');
    }
};
