<?php

use App\Modules\SchoolYear\AssessmentTermDates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Creates assessment terms and links at most one existing assessment per child and term.
    public function up(): void
    {
        // Stores the three independently editable terms for each school year.
        Schema::create('assessment_terms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_year_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('number');
            $table->string('name')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
            $table->unique(['school_year_id', 'number']);
        });

        // Keeps the legacy assessment identity while adding the official booklet slot and term link.
        Schema::table('eccd_evaluations', function (Blueprint $table): void {
            $table->foreignId('assessment_term_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('booklet_sequence')->nullable();
            $table->boolean('is_term_recheck')->default(false);
            $table->unique(['student_id', 'assessment_term_id'], 'eccd_evaluations_child_term_unique');
            $table->index(['school_year_id', 'tested_on', 'id'], 'eccd_evaluations_year_test_date_idx');
            $table->index(['student_id', 'instrument', 'window_min_months', 'status', 'tested_on'], 'eccd_evaluations_window_history_idx');
        });

        foreach (DB::table('school_years')->lazyById() as $year) {
            foreach (AssessmentTermDates::defaults($year->starts_on, $year->ends_on) as $dates) {
                $termId = DB::table('assessment_terms')->insertGetId($dates + [
                    'school_year_id' => $year->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $this->linkExisting($year->id, $termId, $dates);
            }
        }
    }

    // Prefers the latest finalized evaluation in a term and retains other rows as unlinked history.
    private function linkExisting(int $yearId, int $termId, array $dates): void
    {
        $ranked = DB::table('eccd_evaluations')->where('school_year_id', $yearId)
            ->whereBetween('tested_on', [$dates['starts_on'], $dates['ends_on']])
            ->selectRaw("id, ROW_NUMBER() OVER (PARTITION BY student_id ORDER BY CASE WHEN status = 'finalized' THEN 0 ELSE 1 END, tested_on DESC, id DESC) AS position");
        $chosen = DB::query()->fromSub($ranked, 'term_candidates')->where('position', 1)->select('id');

        DB::table('eccd_evaluations')->whereIn('id', $chosen)->update([
            'assessment_term_id' => $termId,
            'booklet_sequence' => DB::raw("CASE WHEN instrument = 'record-2' THEN ".(int) $dates['number'].' ELSE sequence END'),
        ]);

        DB::table('eccd_evaluations')->where('assessment_term_id', $termId)
            ->whereNotNull('window_min_months')->whereExists(
                // Identifies earlier published assessments in the same Record 1 window.
                static fn (Builder $prior): Builder => $prior->from('eccd_evaluations as prior')
                    ->whereColumn('prior.student_id', 'eccd_evaluations.student_id')
                    ->whereColumn('prior.instrument', 'eccd_evaluations.instrument')
                    ->whereColumn('prior.window_min_months', 'eccd_evaluations.window_min_months')
                    ->whereColumn('prior.tested_on', '<', 'eccd_evaluations.tested_on')
                    ->where('prior.tested_on', '<', $dates['starts_on'])->where('prior.status', 'finalized')
            )->update(['is_term_recheck' => true]);
    }

    // Removes term metadata and indexes while retaining every original assessment and score.
    public function down(): void
    {
        // Removes term constraints before removing the columns they reference.
        Schema::table('eccd_evaluations', function (Blueprint $table): void {
            $table->dropForeign(['assessment_term_id']);
            $table->dropIndex(['assessment_term_id']);
            $table->dropUnique('eccd_evaluations_child_term_unique');
            $table->dropIndex('eccd_evaluations_year_test_date_idx');
            $table->dropIndex('eccd_evaluations_window_history_idx');
        });

        // Restores the original evaluation table columns.
        Schema::table('eccd_evaluations', function (Blueprint $table): void {
            $table->dropColumn(['assessment_term_id', 'booklet_sequence', 'is_term_recheck']);
        });

        Schema::dropIfExists('assessment_terms');
    }
};
