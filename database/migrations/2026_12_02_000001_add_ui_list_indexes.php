<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Indexes the active child picker and the unfiltered request queue.
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->index(['is_active', 'first_name', 'id'], 'students_child_picker_index');
            $table->index(['teacher_id', 'is_active', 'first_name', 'id'], 'students_cdw_child_picker_index');
        });

        Schema::table('account_requests', function (Blueprint $table) {
            $table->index(['created_at', 'id'], 'account_requests_latest_index');
        });
    }

    // Removes the list indexes when rolling back this migration.
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('students_child_picker_index');
            $table->dropIndex('students_cdw_child_picker_index');
        });

        Schema::table('account_requests', function (Blueprint $table) {
            $table->dropIndex('account_requests_latest_index');
        });
    }
};
