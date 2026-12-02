<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Creates Practice history and credits every child with a legacy score for a game.
    public function up(): void
    {
        Schema::create('game_practice_completions',
            // Keeps a single history row per child and game.
            function (Blueprint $table): void {
                $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
                $table->string('game_slug');
                $table->timestamp('first_completed_at');
                $table->timestamp('last_completed_at');
                $table->unsignedInteger('times_completed');
                $table->primary(['student_id', 'game_slug']);
            });

        Schema::table('students',
            // Supports deterministic paging on the CDW assignment screen.
            function (Blueprint $table): void {
                $table->index(['teacher_id', 'is_active', 'class_name', 'first_name', 'last_name', 'id'], 'students_cdw_game_picker_idx');
            });

        DB::table('game_practice_completions')->insertUsing(
            ['student_id', 'game_slug', 'first_completed_at', 'last_completed_at', 'times_completed'],
            DB::table('game_scores')
                ->selectRaw('student_id, game_type, MIN(COALESCE(created_at, ?)), MAX(COALESCE(updated_at, created_at, ?)), 1', [now(), now()])
                ->groupBy('student_id', 'game_type'),
        );
    }

    // Removes the Practice table and assignment index while preserving scores.
    public function down(): void
    {
        Schema::dropIfExists('game_practice_completions');

        Schema::table('students',
            // Removes the index used by the paginated assignment screen.
            function (Blueprint $table): void {
                $table->dropIndex('students_cdw_game_picker_idx');
            });
    }
};
