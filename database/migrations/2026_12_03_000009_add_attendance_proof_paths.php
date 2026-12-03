<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Adds private proof references to drafts, submitted marks, and correction history.
    public function up(): void
    {
        foreach (['attendance_draft_marks', 'attendance', 'attendance_corrections'] as $name) {
            Schema::table($name,
                // Adds an optional reference for existing and newly recorded marks.
                static fn (Blueprint $table) => $table->string('proof_path')->nullable());
        }

        Schema::table('attendance_corrections',
            // Preserves the original file reference if a correction replaces it.
            static fn (Blueprint $table) => $table->string('from_proof_path')->nullable());
    }

    // Removes the new references while preserving existing attendance records.
    public function down(): void
    {
        Schema::table('attendance_corrections',
            // Removes the additional history reference.
            static fn (Blueprint $table) => $table->dropColumn('from_proof_path'));

        foreach (['attendance_draft_marks', 'attendance', 'attendance_corrections'] as $name) {
            Schema::table($name,
                // Rolls back the proof reference without removing attendance rows.
                static fn (Blueprint $table) => $table->dropColumn('proof_path'));
        }
    }
};
