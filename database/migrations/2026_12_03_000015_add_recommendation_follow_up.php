<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Adds the follow-up step a CDW records after accepting a recommendation.
    public function up(): void
    {
        Schema::table('expert_recommendations',
            // Stores when, by whom, and with what note the follow-up was done.
            function (Blueprint $table): void {
                $table->timestamp('followed_up_at')->nullable();
                $table->unsignedBigInteger('followed_up_by')->nullable()->index();
                $table->text('follow_up_note')->nullable();
            });

        if ($this->enforcesForeignKeysInPlace()) {
            Schema::table('expert_recommendations',
                // Links the follow-up to the worker without rebuilding the table and its partial unique index.
                function (Blueprint $table): void {
                    $table->foreign('followed_up_by')->references('id')->on('users')->nullOnDelete();
                });
        }
    }

    // Returns followed-up rows to accepted and removes the follow-up columns.
    public function down(): void
    {
        DB::table('expert_recommendations')->where('status', 'followed_up')->update(['status' => 'accepted']);
        Schema::table('expert_recommendations',
            // Removes the follow-up constraint and index before their column.
            function (Blueprint $table): void {
                if ($this->enforcesForeignKeysInPlace()) {
                    $table->dropForeign(['followed_up_by']);
                }
                $table->dropIndex(['followed_up_by']);
            });
        Schema::table('expert_recommendations',
            // Removes the follow-up columns.
            function (Blueprint $table): void {
                $table->dropColumn(['followed_up_at', 'followed_up_by', 'follow_up_note']);
            });
    }

    // Tells whether the database can add a foreign key without SQLite's full table rebuild.
    private function enforcesForeignKeysInPlace(): bool
    {
        return DB::connection()->getDriverName() !== 'sqlite';
    }
};
