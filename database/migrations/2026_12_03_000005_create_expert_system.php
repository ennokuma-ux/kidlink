<?php

use App\Modules\Expert\Services\ExpertRuleImporter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Preserves the unused stub, creates the rule and review tables, and loads the knowledge base.
    public function up(): void
    {
        Schema::rename('expert_recommendations', 'legacy_expert_recommendations');
        $this->renameLegacyObjects('expert_recommendations', 'legacy_expert_recommendations');

        Schema::create('expert_rules',
            // Stores versioned rule content and activation state.
            function (Blueprint $table): void {
                $table->id();
                $table->string('code')->unique();
                $table->json('name');
                $table->json('recommendation');
                $table->string('category')->index();
                $table->string('severity');
                $table->string('status')->index();
                $table->json('source');
                $table->string('per')->nullable();
                $table->json('conditions');
                $table->json('actions');
                $table->boolean('active')->index();
                $table->unsignedInteger('version');
                $table->timestamps();
            });

        Schema::create('expert_recommendations',
            // Keeps the record, its source snapshots, and the CDW decision together.
            function (Blueprint $table): void {
                $table->id();
                $table->foreignId('student_id')->index()->constrained()->restrictOnDelete();
                $table->foreignId('rule_id')->index()->constrained('expert_rules')->restrictOnDelete();
                $table->unsignedInteger('rule_version');
                $table->json('rule_snapshot');
                $table->foreignId('school_year_id')->index()->constrained()->restrictOnDelete();
                $table->foreignId('section_id')->nullable()->index()->constrained()->restrictOnDelete();
                $table->string('subject')->nullable();
                $table->string('severity')->index();
                $table->json('facts_snapshot');
                $table->string('evidence_key')->nullable();
                $table->string('status')->index();
                $table->string('trigger');
                $table->foreignId('reviewer_id')->nullable()->index()->constrained('users')->restrictOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_note')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
                $table->index(['school_year_id', 'student_id', 'status', 'id'], 'expert_recommendation_lookup');
            });

        DB::statement("CREATE UNIQUE INDEX expert_one_pending ON expert_recommendations (student_id, rule_id, school_year_id, COALESCE(subject, '')) WHERE status = 'pending'");
        Schema::table('eccd_evaluations',
            // Supports the latest finalized score query within each school year.
            function (Blueprint $table): void {
                $table->index(['school_year_id', 'status', 'student_id', 'tested_on', 'id'], 'eccd_year_latest_result');
            });
        Schema::table('game_scores',
            // Supports recent completed scores per child and topic.
            function (Blueprint $table): void {
                $table->index(['student_id', 'game_type', 'created_at', 'id'], 'expert_recent_game_levels');
            });
        app(ExpertRuleImporter::class)->sync();
    }

    // Removes the replacement schema and restores the original stub and its names.
    public function down(): void
    {
        Schema::table('game_scores',
            // Removes the game lookup added for this phase.
            function (Blueprint $table): void {
                $table->dropIndex('expert_recent_game_levels');
            });
        Schema::table('eccd_evaluations',
            // Removes the active-year score lookup added for this phase.
            function (Blueprint $table): void {
                $table->dropIndex('eccd_year_latest_result');
            });
        Schema::drop('expert_recommendations');
        Schema::drop('expert_rules');
        Schema::rename('legacy_expert_recommendations', 'expert_recommendations');
        $this->renameLegacyObjects('legacy_expert_recommendations', 'expert_recommendations');
    }

    // Frees or restores the PostgreSQL names attached to the original table.
    private function renameLegacyObjects(string $from, string $to): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER SEQUENCE {$from}_id_seq RENAME TO {$to}_id_seq");
            DB::statement("ALTER TABLE $to RENAME CONSTRAINT {$from}_pkey TO {$to}_pkey");
        }
    }
};
