<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Indexes shared student login checks and the active and archived account lists.
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->index('user_id');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->index(['is_active', 'first_name', 'last_name', 'id'], 'users_account_status_name_index');
        });
    }

    // Drops the lookup indexes while leaving child profiles and links intact.
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex(['user_id']);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_account_status_name_index');
        });
    }
};
