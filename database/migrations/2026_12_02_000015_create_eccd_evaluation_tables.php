<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Creates official assessment storage alongside the legacy observations.
    public function up(): void
    {
        // Stores each assessment, its profile snapshot, and its published result.
        Schema::create('eccd_evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_year_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('enrollment_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('instrument')->index();
            $table->unsignedTinyInteger('sequence');
            $table->unsignedSmallInteger('window_min_months')->nullable();
            $table->unsignedSmallInteger('window_max_months')->nullable();
            $table->date('tested_on');
            $table->unsignedSmallInteger('age_years');
            $table->unsignedTinyInteger('age_months');
            $table->unsignedTinyInteger('age_days');
            $table->unsignedSmallInteger('age_total_months');
            $table->foreignId('examiner_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('examiner_name');
            $table->string('place');
            $table->string('start_point')->nullable();
            $table->string('status');
            $table->unsignedInteger('revision')->default(0);
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('siblings_count');
            $table->unsignedSmallInteger('birth_order');
            $table->boolean('presently_studying');
            $table->string('school_name')->nullable();
            $table->json('examiner_notes');
            $table->unsignedSmallInteger('sum_scaled')->nullable();
            $table->unsignedSmallInteger('standard_score')->nullable();
            $table->foreignId('interpretation_band')->nullable()->index()->constrained('eccd_interpretation_bands')->restrictOnDelete();
            $table->boolean('needs_referral')->default(false);
            $table->timestamps();
            $table->foreign('instrument')->references('code')->on('eccd_instruments')->restrictOnDelete();
            $table->unique(['student_id', 'instrument', 'sequence']);
            $table->index(['student_id', 'tested_on', 'id']);
            $table->index(['student_id', 'status', 'tested_on']);
            $table->index(['status', 'student_id']);
        });

        // Restricts deletion of assessments and reference items that have marks.
        Schema::create('eccd_evaluation_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('eccd_evaluations')->restrictOnDelete();
            $table->foreignId('item_id')->index()->constrained('eccd_items')->restrictOnDelete();
            $table->string('mark');
            $table->text('comment')->nullable();
            $table->unique(['evaluation_id', 'item_id']);
        });

        // Stores a raw and scaled result for each scored domain.
        Schema::create('eccd_domain_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('eccd_evaluations')->restrictOnDelete();
            $table->foreignId('domain_id')->index()->constrained('eccd_domains')->restrictOnDelete();
            $table->unsignedSmallInteger('raw');
            $table->unsignedSmallInteger('scaled')->nullable();
            $table->unique(['evaluation_id', 'domain_id']);
        });

        // Supports the due and overdue roster query within a section.
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->index(['school_year_id', 'section_id', 'status', 'enrolled_on'], 'eccd_section_roster_idx');
        });
    }

    // Drops only the Phase 5 assessment schema when rolling back.
    public function down(): void
    {
        // Removes the added overview lookup index from the existing placement table.
        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropIndex('eccd_section_roster_idx');
        });

        Schema::dropIfExists('eccd_domain_scores');
        Schema::dropIfExists('eccd_evaluation_items');
        Schema::dropIfExists('eccd_evaluations');
    }
};
