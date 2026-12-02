<?php

use App\Modules\Profiling\Actions\CopyLegacyIntake;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Copies historical parent and school-year values while keeping the original columns.
    public function up(): void
    {
        app(CopyLegacyIntake::class)->backfill();
    }

    // Removes copied records while preserving other data and guardians linked after the backfill.
    public function down(): void
    {
        DB::table('enrollments')->where('legacy_imported', true)->delete();
        DB::table('guardian_student')->where('legacy_imported', true)->delete();
        DB::table('guardians')->where('legacy_imported', true)
            ->whereNotIn('id', DB::table('guardian_student')->select('guardian_id'))->delete();
    }
};
