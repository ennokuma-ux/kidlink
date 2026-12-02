<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Gives each existing sheet its first revision.
    public function up(): void
    {
        Schema::table('attendance_sheets', function (Blueprint $table): void {
            $table->unsignedBigInteger('revision')->default(1);
        });
    }

    // Removes the revision column without changing any attendance marks.
    public function down(): void
    {
        Schema::table('attendance_sheets', function (Blueprint $table): void {
            $table->dropColumn('revision');
        });
    }
};
