<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const GROUPS = [
        '1-3 years old' => ['2-3 years old', 24, 47],
        '4-5 years old' => ['4 years to 4 years 11 months', 48, 59],
    ];

    private const CLASS_TABLES = ['students', 'account_requests', 'student_game_assignments'];

    private const BACKUP = 'center_age_group_rename_backup';

    // Renames the old center labels and records enough information for an exact rollback.
    public function up(): void
    {
        Schema::create(self::BACKUP, static function (Blueprint $table): void {
            $table->string('source');
            $table->unsignedBigInteger('record_id');
            $table->string('previous_label');
            $table->string('current_label');
            $table->unsignedInteger('previous_min_months')->nullable();
            $table->unsignedInteger('previous_max_months')->nullable();
            $table->primary(['source', 'record_id']);
        });

        foreach (self::GROUPS as $old => [$new, $min, $max]) {
            foreach (self::CLASS_TABLES as $table) {
                $this->renameClassLabels($table, $old, $new);
            }

            $this->renameSections($old, $new, $min, $max);
        }

        Schema::table('students', static function (Blueprint $table): void {
            $table->index('date_of_birth');
        });
    }

    // Restores the original labels and section bounds only for rows this migration changed.
    public function down(): void
    {
        foreach (self::GROUPS as $old => [$new]) {
            foreach (self::CLASS_TABLES as $table) {
                $ids = DB::table(self::BACKUP)->where('source', $table)->where('previous_label', $old)->select('record_id');
                DB::table($table)->whereIn('id', $ids)->where('class_name', $new)->update(['class_name' => $old]);
            }
        }

        foreach (DB::table(self::BACKUP)->where('source', 'sections')->lazyById(column: 'record_id') as $section) {
            DB::table('sections')->where('id', $section->record_id)->where('name', $section->current_label)->update([
                'name' => $section->previous_label,
                'age_min_months' => $section->previous_min_months,
                'age_max_months' => $section->previous_max_months,
            ]);
        }

        Schema::table('students', static function (Blueprint $table): void {
            $table->dropIndex(['date_of_birth']);
        });

        Schema::drop(self::BACKUP);
    }

    // Updates a label column in bulk while recording the affected row IDs.
    private function renameClassLabels(string $table, string $old, string $new): void
    {
        $rows = DB::table($table)->where('class_name', $old);
        DB::table(self::BACKUP)->insertUsing(
            ['source', 'record_id', 'previous_label', 'current_label'],
            (clone $rows)->selectRaw('?, id, class_name, ?', [$table, $new]),
        );
        $rows->update(['class_name' => $new]);
    }

    // Keeps every section and enrollment link while applying the new age range.
    private function renameSections(string $old, string $new, int $min, int $max): void
    {
        foreach (DB::table('sections')->where('name', $old)->lazyById() as $section) {
            $peers = DB::table('sections')->where('school_year_id', $section->school_year_id)->where('id', '<>', $section->id);
            $name = $this->availableName($peers, $new, $section->id);

            DB::table(self::BACKUP)->insert([
                'source' => 'sections',
                'record_id' => $section->id,
                'previous_label' => $old,
                'current_label' => $name,
                'previous_min_months' => $section->age_min_months,
                'previous_max_months' => $section->age_max_months,
            ]);
            DB::table('sections')->where('id', $section->id)->update([
                'name' => $name, 'age_min_months' => $min, 'age_max_months' => $max,
            ]);
        }
    }

    // Adds a unique numeric suffix when the new label already exists in the year.
    private function availableName(Builder $peers, string $name, int $id): string
    {
        $candidate = $name;
        while ((clone $peers)->where('name', $candidate)->exists()) {
            $candidate = $name.' ('.$id++.')';
        }

        return $candidate;
    }
};
