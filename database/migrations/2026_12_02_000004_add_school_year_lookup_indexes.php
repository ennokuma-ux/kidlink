<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Indexes legacy year lookups, active CDW selection and bootstrap email checks.
    public function up(): void
    {
        // Supports distinct academic-year labels from legacy account requests.
        Schema::table('account_requests', function (Blueprint $table): void {
            $table->index('academic_year');
        });

        // Supports ordered pages of active CDWs.
        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role', 'is_active', 'first_name', 'last_name', 'id'], 'users_active_role_name_index');
        });

        DB::statement('CREATE INDEX users_lower_email_index ON users (lower(email))');
    }

    // Removes the lookup indexes introduced by this migration.
    public function down(): void
    {
        DB::statement('DROP INDEX users_lower_email_index');

        // Removes the CDW picker index.
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_active_role_name_index');
        });

        // Removes the account request year index.
        Schema::table('account_requests', function (Blueprint $table): void {
            $table->dropIndex(['academic_year']);
        });
    }
};
