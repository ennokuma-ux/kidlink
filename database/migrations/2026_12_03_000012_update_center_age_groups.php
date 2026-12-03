<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BACKUP = 'r4_age_group_changes';

    private const LABEL_COLUMNS = [
        'students' => 'class_name', 'account_requests' => 'class_name',
        'student_game_assignments' => 'class_name', 'activities' => 'group_name',
    ];

    private const OLD = '4 years to 4 years 11 months';

    private const NEW = '3 years to 4 years 11 months';

    // Renames stored age group labels and adjusts the former standard section ranges.
    public function up(): void
    {
        Schema::create(self::BACKUP,
            // Stores the original values of each changed row for rollback.
            static function (Blueprint $table): void {
                $table->string('source');
                $table->unsignedBigInteger('record_id');
                $table->string('previous_name')->nullable();
                $table->unsignedInteger('previous_min')->nullable();
                $table->unsignedInteger('previous_max')->nullable();
                $table->string('current_name')->nullable();
                $table->unsignedInteger('current_min')->nullable();
                $table->unsignedInteger('current_max')->nullable();
                $table->primary(['source', 'record_id']);
            });

        foreach (self::LABEL_COLUMNS as $table => $column) {
            $rows = DB::table($table)->where($column, self::OLD);
            DB::table(self::BACKUP)->insertUsing(['source', 'record_id', 'previous_name'],
                (clone $rows)->selectRaw('?, id, '.$column, [$table]));
            $rows->update([$column => self::NEW]);
        }

        $requests = DB::table('account_requests')->where('payload->placement->section', self::OLD);
        DB::table(self::BACKUP)->insertUsing(['source', 'record_id', 'previous_name'],
            (clone $requests)->selectRaw('?, id, ?', ['intake_payload', self::OLD]));
        $requests->update(['payload->placement->section' => self::NEW]);

        $this->updateSections(['2-3 years old', 'Sunflowers'], 24, 47, 24, 35);
        $this->updateSections([self::OLD, 'Rainbows'], 48, 59, 36, 59);
        $this->updateSections([self::OLD], null, null, null, null);

        Schema::table('students',
            // Indexes roster name sorting and sex filtering across database engines.
            static function (Blueprint $table): void {
                $table->index(['last_name', 'first_name', 'id'], 'r4_students_name_index');
                $table->index('sex', 'r4_students_sex_index');
            });
        Schema::table('activities',
            // Indexes the planner's week and the worker's scheduling conflict lookup.
            static function (Blueprint $table): void {
                $table->index(['teacher_id', 'week_start', 'day_of_week', 'start_time'], 'r4_activities_week_index');
            });
    }

    // Restores the prior labels and bounds on the rows this migration changed.
    public function down(): void
    {
        foreach (self::LABEL_COLUMNS as $table => $column) {
            DB::table($table)->where($column, self::NEW)
                ->whereIn('id', DB::table(self::BACKUP)->where('source', $table)->select('record_id'))
                ->update([$column => self::OLD]);
        }
        DB::table('account_requests')->where('payload->placement->section', self::NEW)
            ->whereIn('id', DB::table(self::BACKUP)->where('source', 'intake_payload')->select('record_id'))
            ->update(['payload->placement->section' => self::OLD]);

        foreach (DB::table(self::BACKUP)->where('source', 'sections')->lazyById(column: 'record_id') as $saved) {
            DB::table('sections')->where('id', $saved->record_id)->where('name', $saved->current_name)
                ->where('age_min_months', $saved->current_min)->where('age_max_months', $saved->current_max)
                ->update(['name' => $saved->previous_name, 'age_min_months' => $saved->previous_min, 'age_max_months' => $saved->previous_max]);
        }

        Schema::table('students',
            // Removes only the indexes introduced by this migration.
            static function (Blueprint $table): void {
                $table->dropIndex('r4_students_name_index');
                $table->dropIndex('r4_students_sex_index');
            });
        Schema::table('activities',
            // Removes the planner index introduced by this migration.
            static function (Blueprint $table): void {
                $table->dropIndex('r4_activities_week_index');
            });
        Schema::drop(self::BACKUP);
    }

    // Updates only matching baseline sections, retaining a backup of each original value.
    private function updateSections(array $names, ?int $oldMin, ?int $oldMax, ?int $min, ?int $max): void
    {
        $rows = DB::table('sections')->whereIn('name', $names);
        if ($oldMin !== null) {
            $rows->where('age_min_months', $oldMin)->where('age_max_months', $oldMax);
        }

        foreach ($rows->lazyById() as $section) {
            $name = $section->name === self::OLD ? $this->availableName($section) : $section->name;
            $bounds = [$min ?? $section->age_min_months, $max ?? $section->age_max_months];
            DB::table(self::BACKUP)->insert([
                'source' => 'sections', 'record_id' => $section->id, 'previous_name' => $section->name,
                'previous_min' => $section->age_min_months, 'previous_max' => $section->age_max_months,
                'current_name' => $name, 'current_min' => $bounds[0], 'current_max' => $bounds[1],
            ]);
            DB::table('sections')->where('id', $section->id)->update([
                'name' => $name, 'age_min_months' => $bounds[0], 'age_max_months' => $bounds[1],
            ]);
        }
    }

    // Preserves both sections if a school year already has the new label.
    private function availableName(object $section): string
    {
        $candidate = self::NEW;
        $suffix = $section->id;
        $peers = DB::table('sections')->where('school_year_id', $section->school_year_id)->where('id', '<>', $section->id);
        while ((clone $peers)->where('name', $candidate)->exists()) {
            $candidate = self::NEW.' ('.$suffix++.')';
        }

        return $candidate;
    }
};
