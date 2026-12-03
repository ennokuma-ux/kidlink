<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Defaults section audio to on and each child's color helper to off.
    public function up(): void
    {
        // Adds switches for music and effects to each section.
        Schema::table('sections', function (Blueprint $table): void {
            $table->boolean('game_music')->default(true);
            $table->boolean('game_sounds')->default(true);
        });

        // Adds the child's optional color helper.
        Schema::table('students', function (Blueprint $table): void {
            $table->boolean('color_helper')->default(false);
        });
    }

    // Removes the three preference columns.
    public function down(): void
    {
        // Removes both section audio switches.
        Schema::table('sections', function (Blueprint $table): void {
            $table->dropColumn(['game_music', 'game_sounds']);
        });

        // Removes the child preference.
        Schema::table('students', function (Blueprint $table): void {
            $table->dropColumn('color_helper');
        });
    }
};
