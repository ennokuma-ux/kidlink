<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Creates indexed tables for the verified ECCD reference data.
    public function up(): void
    {
        // Identifies each booklet and its administration schedule.
        Schema::create('eccd_instruments', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('source');
            $table->string('edition');
            $table->unsignedSmallInteger('age_min_months');
            $table->unsignedSmallInteger('age_max_months');
            $table->unsignedTinyInteger('max_evaluations');
            $table->json('assessment_windows');
            $table->json('rules');
            $table->index(['age_min_months', 'age_max_months']);
        });

        // Keeps the domain order and item counts for each booklet.
        Schema::create('eccd_domains', function (Blueprint $table): void {
            $table->id();
            $table->string('instrument');
            $table->string('key');
            $table->string('name');
            $table->unsignedTinyInteger('position');
            $table->unsignedSmallInteger('item_count');
            $table->foreign('instrument')->references('code')->on('eccd_instruments')->restrictOnDelete();
            $table->unique(['instrument', 'key']);
            $table->index(['instrument', 'position']);
        });

        // Stores each official item and its administration instructions.
        Schema::create('eccd_items', function (Blueprint $table): void {
            $table->id();
            $table->string('instrument');
            $table->foreignId('domain_id')->constrained('eccd_domains')->restrictOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('section')->nullable();
            $table->text('text');
            $table->text('material')->nullable();
            $table->text('procedure')->nullable();
            $table->boolean('parental_report_allowed');
            $table->boolean('must_be_elicited');
            $table->unsignedSmallInteger('source_page');
            $table->foreign('instrument')->references('code')->on('eccd_instruments')->restrictOnDelete();
            $table->unique(['domain_id', 'number']);
            $table->index(['instrument', 'section']);
        });

        // Indexes the age and raw-score ranges printed for each scaled score.
        Schema::create('eccd_scaled_scores', function (Blueprint $table): void {
            $table->id();
            $table->string('instrument');
            $table->foreignId('domain_id')->index()->constrained('eccd_domains')->restrictOnDelete();
            $table->unsignedSmallInteger('age_min_months');
            $table->unsignedSmallInteger('age_max_months');
            $table->unsignedSmallInteger('scaled');
            $table->unsignedSmallInteger('raw_min');
            $table->unsignedSmallInteger('raw_max');
            $table->unsignedSmallInteger('source_page');
            $table->foreign('instrument')->references('code')->on('eccd_instruments')->restrictOnDelete();
            $table->unique(['instrument', 'age_min_months', 'age_max_months', 'domain_id', 'scaled'], 'eccd_scaled_natural_key');
            $table->index(['instrument', 'domain_id', 'age_min_months', 'age_max_months', 'raw_min', 'raw_max'], 'eccd_scaled_lookup');
        });

        // Preserves each published standard-score mapping and its source page.
        Schema::create('eccd_standard_scores', function (Blueprint $table): void {
            $table->id();
            $table->string('instrument');
            $table->unsignedSmallInteger('sum_min');
            $table->unsignedSmallInteger('sum_max');
            $table->unsignedSmallInteger('standard_score');
            $table->unsignedSmallInteger('source_page');
            $table->foreign('instrument')->references('code')->on('eccd_instruments')->restrictOnDelete();
            $table->unique(['instrument', 'sum_min', 'sum_max']);
        });

        // Records the ranges and wording of overall and domain interpretations.
        Schema::create('eccd_interpretation_bands', function (Blueprint $table): void {
            $table->id();
            $table->string('type');
            $table->string('range_label');
            $table->unsignedSmallInteger('min_score')->nullable();
            $table->unsignedSmallInteger('max_score')->nullable();
            $table->string('label');
            $table->unsignedTinyInteger('monitor_after_months')->nullable();
            $table->unsignedSmallInteger('source_page');
            $table->unsignedSmallInteger('printed_page');
            $table->unique(['type', 'range_label']);
            $table->index(['type', 'min_score', 'max_score']);
        });

        // Tracks source fingerprints, supplementary pages, and the initial import's rollback.
        Schema::create('eccd_reference_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('file')->unique();
            $table->char('sha256', 64);
            $table->json('metadata');
            $table->json('migration_changes')->nullable();
        });
    }

    // Removes the reference schema after assessment tables and initial data are rolled back.
    public function down(): void
    {
        Schema::dropIfExists('eccd_reference_versions');
        Schema::dropIfExists('eccd_interpretation_bands');
        Schema::dropIfExists('eccd_standard_scores');
        Schema::dropIfExists('eccd_scaled_scores');
        Schema::dropIfExists('eccd_items');
        Schema::dropIfExists('eccd_domains');
        Schema::dropIfExists('eccd_instruments');
    }
};
