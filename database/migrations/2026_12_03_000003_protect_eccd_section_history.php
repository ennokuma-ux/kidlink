<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Snapshots the recorded section and indexes the unfinished work query.
    public function up(): void
    {
        Schema::table('eccd_evaluations', function (Blueprint $table): void {
            $table->foreignId('section_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->index(['school_year_id', 'status', 'tested_on', 'id'], 'eccd_year_draft_index');
        });

        DB::table('eccd_evaluations')->whereNotNull('enrollment_id')->update([
            'section_id' => DB::table('enrollments')->select('section_id')->whereColumn('enrollments.id', 'eccd_evaluations.enrollment_id'),
        ]);
    }

    // Removes the added section snapshot and indexes while preserving evaluations.
    public function down(): void
    {
        Schema::table('eccd_evaluations', function (Blueprint $table): void {
            $table->dropIndex('eccd_year_draft_index');
            $table->dropIndex(['section_id']);
            $table->dropConstrainedForeignId('section_id');
        });
    }
};
