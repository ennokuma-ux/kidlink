<?php

use App\Support\AcademicYear;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Imports recognizable legacy labels as draft years with configured dates.
    public function up(): void
    {
        $labels = DB::table('students')->select('academic_year')
            ->whereNotNull('academic_year')->where('academic_year', '<>', '')
            ->union(DB::table('account_requests')->select('academic_year')->whereNotNull('academic_year')->where('academic_year', '<>', ''))
            ->orderBy('academic_year');
        $startsOn = config('kidlink.school_year.starts_on');
        $endsOn = config('kidlink.school_year.ends_on');
        $timestamp = now();
        $drafts = [];

        foreach ($labels->lazy() as $row) {
            $years = AcademicYear::parse($row->academic_year);
            if ($years === null) {
                continue;
            }

            $label = $years['start'].'-'.$years['end'];
            $drafts[$label] = [
                'label' => $label,
                'starts_on' => $years['start'].'-'.$startsOn,
                'ends_on' => $years['end'].'-'.$endsOn,
                'legacy_imported' => true,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        DB::table('school_years')->insertOrIgnore(array_values($drafts));
    }

    // Removes only imported drafts that have remained unused since the import.
    public function down(): void
    {
        DB::table('school_years')
            ->where('legacy_imported', true)
            ->where('status', 'draft')
            ->whereNotIn('id', DB::table('sections')->select('school_year_id'))
            ->whereNotIn('id', DB::table('school_calendar_days')->select('school_year_id'))
            ->delete();
    }
};
