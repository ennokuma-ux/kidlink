<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Adds year-specific enrollment, intake details, and placement indexes.
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->enum('session', ['morning', 'afternoon', 'whole_day'])->nullable();
            $table->date('enrolled_on');
            $table->enum('status', ['continuing', 'dropped_out', 'graduated', 'transferred'])->default('continuing');
            $table->text('status_reason')->nullable();
            $table->enum('participation', ['cash', 'in_kind', 'none'])->nullable();
            $table->decimal('participation_amount', 12, 2)->nullable();
            $table->json('past_eccd_experience')->nullable();
            $table->unsignedInteger('age_months_at_start');
            $table->enum('eligibility', ['eligible', 'below_range', 'above_range']);
            $table->text('eligibility_reason')->nullable();
            $table->unsignedSmallInteger('birth_order')->nullable();
            $table->unsignedSmallInteger('siblings_count')->nullable();
            $table->string('facility_name')->nullable();
            $table->string('facility_region')->nullable();
            $table->string('facility_province')->nullable();
            $table->string('facility_city')->nullable();
            $table->string('facility_barangay')->nullable();
            $table->string('facility_street')->nullable();
            $table->string('service_provider')->nullable();
            $table->enum('breastfeeding', ['none', 'exclusive', 'mixed'])->nullable();
            $table->unsignedSmallInteger('breastfeeding_months')->nullable();
            $table->boolean('supplementary_feeding')->nullable();
            $table->unsignedSmallInteger('supplementary_feeding_days')->nullable();
            $table->boolean('has_disability')->nullable();
            $table->text('disability')->nullable();
            $table->text('disability_cause')->nullable();
            $table->boolean('referred_for_disability')->nullable();
            $table->text('disability_referral_details')->nullable();
            $table->boolean('listahanan')->nullable();
            $table->boolean('pantawid_beneficiary')->nullable();
            $table->string('pantawid_household_id')->nullable();
            $table->boolean('legacy_imported')->default(false);
            $table->timestamps();
            $table->unique(['student_id', 'school_year_id']);
            $table->index(['student_id', 'enrolled_on', 'id']);
            $table->index(['school_year_id', 'id']);
            $table->index(['school_year_id', 'section_id', 'id']);
            $table->index(['school_year_id', 'status', 'id']);
            $table->index(['school_year_id', 'eligibility', 'id']);
        });

        Schema::table('sections', function (Blueprint $table): void {
            $table->index(['school_year_id', 'age_min_months', 'age_max_months', 'id'], 'sections_enrollment_ages_idx');
        });

        Schema::table('eccd_records', function (Blueprint $table): void {
            $table->index(['student_id', 'assessed_at', 'id'], 'eccd_child_history_idx');
        });
    }

    // Drops the enrollment table and its added lookup indexes.
    public function down(): void
    {
        Schema::dropIfExists('enrollments');

        Schema::table('sections', function (Blueprint $table): void {
            $table->dropIndex('sections_enrollment_ages_idx');
        });

        Schema::table('eccd_records', function (Blueprint $table): void {
            $table->dropIndex('eccd_child_history_idx');
        });
    }
};
