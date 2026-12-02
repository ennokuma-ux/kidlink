<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Creates the audit history and indexes its filters and chronological order.
    public function up(): void
    {
        // Stores the actor, subject, snapshots and request metadata for each change.
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('subject_type');
            $table->string('subject_id');
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at');
            $table->index(['created_at', 'id']);
            $table->index(['action', 'created_at', 'id']);
            $table->index(['user_id', 'created_at', 'id']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    // Removes the audit table on schema rollback.
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
