<?php

use App\Modules\Notifications\Enums\AnnouncementAudience;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Adds the notification inbox, delivery preferences, reminders and announcement audiences.
    public function up(): void
    {
        // Stores Laravel database notifications with queryable subjects and unread counts.
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type')->index();
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->string('subject_type')->nullable();
            $table->string('subject_id')->nullable()->index();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
            $table->index(['notifiable_type', 'notifiable_id', 'read_at', 'id'], 'notifications_inbox_unread_index');
            $table->index(['notifiable_type', 'notifiable_id', 'created_at', 'id'], 'notifications_inbox_order_index');
            $table->index('read_at');
        });

        // Stores a user's override for an optional notification type.
        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type');
            $table->boolean('enabled');
            $table->timestamps();
            $table->unique(['user_id', 'type']);
        });

        // Prevents repeat delivery for the same child, assessment window and status.
        Schema::create('eccd_due_notices', function (Blueprint $table): void {
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->string('instrument');
            $table->string('window_key');
            $table->string('status');
            $table->timestamp('notified_at');
            $table->unique(['student_id', 'instrument', 'window_key', 'status'], 'eccd_due_notices_window_unique');
        });

        // Defaults existing announcements to the original broad audience.
        Schema::table('announcements', function (Blueprint $table): void {
            $table->string('audience')->default(AnnouncementAudience::Everyone->value)->index();
            $table->foreignId('section_id')->nullable()->index()->constrained()->restrictOnDelete();
        });
    }

    // Removes the Phase 7 tables and restores the previous announcement schema.
    public function down(): void
    {
        // Drops the audience and section lookup with their constraints.
        Schema::table('announcements', function (Blueprint $table): void {
            $table->dropForeign(['section_id']);
            $table->dropIndex(['section_id']);
            $table->dropIndex(['audience']);
            $table->dropColumn(['audience', 'section_id']);
        });

        Schema::dropIfExists('eccd_due_notices');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notifications');
    }
};
