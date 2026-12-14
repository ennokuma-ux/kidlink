<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Indexes the child-scoped histories in their newest-first sort order.
    public function up(): void
    {
        Schema::table('game_scores',
            // Supports the newest result and paginated game history.
            fn (Blueprint $table) => $table->index(['student_id', 'updated_at', 'id'], 'parent_game_score_history')
        );
        Schema::table('activity_attendance',
            // Supports the paginated classroom score history.
            fn (Blueprint $table) => $table->index(['student_id', 'created_at', 'id'], 'parent_activity_score_history')
        );
    }

    // Removes the history indexes without modifying scores or attendance records.
    public function down(): void
    {
        Schema::table('game_scores',
            // Removes the game history index.
            fn (Blueprint $table) => $table->dropIndex('parent_game_score_history')
        );
        Schema::table('activity_attendance',
            // Removes the classroom history index.
            fn (Blueprint $table) => $table->dropIndex('parent_activity_score_history')
        );
    }
};
