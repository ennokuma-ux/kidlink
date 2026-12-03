<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BACKUP = 'section_name_changes';

    private const GROUPS = [
        '2-3 years old' => [24, 35],
        '3 years to 4 years 11 months' => [36, 59],
    ];

    // Names each section after its age group when it is the only section with those ages in its school year.
    public function up(): void
    {
        Schema::create(self::BACKUP,
            // Keeps each original name so the rename can be undone.
            static function (Blueprint $table): void {
                $table->unsignedBigInteger('section_id')->primary();
                $table->string('previous_name');
                $table->string('current_name');
            });

        foreach (self::GROUPS as $name => [$min, $max]) {
            $onlyOnes = DB::table('sections')->where('age_min_months', $min)->where('age_max_months', $max)
                ->groupBy('school_year_id')->havingRaw('COUNT(*) = 1')->select('school_year_id');
            $sections = DB::table('sections')->where('age_min_months', $min)->where('age_max_months', $max)
                ->whereIn('school_year_id', $onlyOnes)->where('name', '!=', $name)
                ->whereNotExists(
                    // Skips a school year that already uses the age group name for another section.
                    static fn ($taken) => $taken->from('sections as taken')->whereColumn('taken.school_year_id', 'sections.school_year_id')
                        ->where('taken.name', $name)
                )->orderBy('id')->get(['id', 'name']);

            foreach ($sections as $section) {
                DB::table(self::BACKUP)->insert(['section_id' => $section->id, 'previous_name' => $section->name, 'current_name' => $name]);
                DB::table('sections')->where('id', $section->id)->update(['name' => $name]);
            }
        }
    }

    // Restores the original names on sections that still carry the age group name.
    public function down(): void
    {
        foreach (DB::table(self::BACKUP)->orderBy('section_id')->get() as $saved) {
            DB::table('sections')->where('id', $saved->section_id)->where('name', $saved->current_name)
                ->update(['name' => $saved->previous_name]);
        }

        Schema::drop(self::BACKUP);
    }
};
