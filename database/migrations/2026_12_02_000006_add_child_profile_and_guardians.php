<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Adds structured child details and linked guardian records.
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->string('middle_name')->nullable();
            $table->string('name_extension')->nullable();
            $table->string('nickname')->nullable();
            $table->string('birthplace')->nullable();
            $table->boolean('birth_registered')->nullable();
            $table->string('religion')->nullable();
            $table->string('ethnicity')->nullable();
            $table->string('address_street')->nullable();
            $table->string('address_barangay')->nullable();
            $table->string('address_city')->nullable();
            $table->string('address_province')->nullable();
            $table->string('address_region')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamp('photo_consent_at')->nullable();
            $table->foreignId('photo_consent_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->index(['date_of_birth', 'last_name', 'first_name'], 'students_profile_identity_idx');
            $table->index(['last_name', 'first_name', 'id'], 'students_profile_names_idx');
            $table->index(['teacher_id', 'is_active', 'class_name'], 'students_cdw_account_section_idx');
            $table->index(['teacher_id', 'is_active', 'dominant_hand'], 'students_cdw_account_hand_idx');
            $table->index(['teacher_id', 'is_active', 'date_of_birth', 'id'], 'students_cdw_account_birth_idx');
            $table->index(['teacher_id', 'is_active', 'enrolled_date', 'id'], 'students_cdw_account_enrolled_idx');
            $table->index(['teacher_id', 'is_active', 'created_at', 'id'], 'students_cdw_account_created_idx');
        });

        Schema::create('guardians', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('last_name');
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('occupation')->nullable();
            $table->enum('occupational_status', ['employed', 'unemployed', 'retired', 'ofw', 'other'])->nullable();
            $table->enum('educational_attainment', [
                'elementary_graduate', 'high_school_graduate', 'college_graduate',
                'technical_vocational_graduate', 'masteral', 'doctoral',
            ])->nullable();
            $table->string('contact')->nullable();
            $table->string('address_street')->nullable();
            $table->string('address_barangay')->nullable();
            $table->string('address_city')->nullable();
            $table->string('address_province')->nullable();
            $table->string('address_region')->nullable();
            $table->boolean('legacy_imported')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['last_name', 'first_name', 'id']);
        });

        Schema::create('guardian_student', function (Blueprint $table): void {
            $table->foreignId('guardian_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->index()->constrained()->restrictOnDelete();
            $table->enum('relationship', ['father', 'mother', 'guardian', 'grandparent', 'other']);
            $table->boolean('is_primary')->default(false);
            $table->boolean('legacy_imported')->default(false);
            $table->timestamp('unlinked_at')->nullable();
            $table->timestamps();
            $table->unique(['guardian_id', 'student_id']);
            $table->index(['student_id', 'unlinked_at', 'is_primary', 'guardian_id'], 'guardian_student_current_idx');
        });

        Schema::table('account_requests', function (Blueprint $table): void {
            $table->json('payload')->nullable();
        });
    }

    // Removes only the schema added for the child profile and guardian feature.
    public function down(): void
    {
        Schema::dropIfExists('guardian_student');
        Schema::dropIfExists('guardians');

        Schema::table('account_requests', function (Blueprint $table): void {
            $table->dropColumn('payload');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex('students_profile_identity_idx');
            $table->dropIndex('students_profile_names_idx');
            $table->dropIndex('students_cdw_account_section_idx');
            $table->dropIndex('students_cdw_account_hand_idx');
            $table->dropIndex('students_cdw_account_birth_idx');
            $table->dropIndex('students_cdw_account_enrolled_idx');
            $table->dropIndex('students_cdw_account_created_idx');
            $table->dropIndex(['photo_consent_by']);
            $table->dropConstrainedForeignId('photo_consent_by');
            $table->dropColumn([
                'middle_name', 'name_extension', 'nickname', 'birthplace', 'birth_registered', 'religion', 'ethnicity',
                'address_street', 'address_barangay', 'address_city', 'address_province', 'address_region',
                'photo_path', 'photo_consent_at',
            ]);
        });
    }
};
