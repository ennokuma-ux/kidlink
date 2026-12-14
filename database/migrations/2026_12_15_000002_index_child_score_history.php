<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Indexes each child's dated score history for the newest-first win streak.
    public function up(): void
    {
        Schema::table('game_scores',
            static fn (Blueprint $table) => $table->index(['student_id', 'created_at', 'id'], 'game_scores_child_history_idx')
        );
    }

    // Removes the child score history index.
    public function down(): void
    {
        Schema::table('game_scores',
            static fn (Blueprint $table) => $table->dropIndex('game_scores_child_history_idx')
        );
    }
};
