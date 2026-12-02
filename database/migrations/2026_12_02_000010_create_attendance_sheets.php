<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Creates section sheets, isolated draft marks, and the roster lookup indexes.
    public function up(): void
    {
        Schema::create('attendance_sheets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->enum('status', ['draft', 'submitted'])->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['section_id', 'date']);
            $table->index(['school_year_id', 'status', 'date']);
            $table->index(['status', 'date', 'id']);
        });

        Schema::create('attendance_draft_marks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_sheet_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->index()->constrained()->restrictOnDelete();
            $table->enum('status', ['Present', 'Late', 'Absent', 'Excused']);
            $table->time('arrival_time')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->unique(['attendance_sheet_id', 'student_id'], 'attendance_draft_sheet_student_unique');
            $table->index(['attendance_sheet_id', 'status']);
        });

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->index(['school_year_id', 'section_id', 'status', 'enrolled_on', 'student_id'], 'enrollments_attendance_roster_idx');
        });

        Schema::table('sections', function (Blueprint $table): void {
            $table->index(['school_year_id', 'teacher_id', 'name'], 'sections_attendance_assignee_idx');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->index(['last_name', 'first_name', 'id'], 'students_attendance_name_idx');
        });
    }

    // Removes the new draft tables and roster indexes in dependency order.
    public function down(): void
    {
        Schema::dropIfExists('attendance_draft_marks');
        Schema::dropIfExists('attendance_sheets');

        Schema::table('enrollments', function (Blueprint $table): void {
            $table->dropIndex('enrollments_attendance_roster_idx');
        });

        Schema::table('sections', function (Blueprint $table): void {
            $table->dropIndex('sections_attendance_assignee_idx');
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropIndex('students_attendance_name_idx');
        });
    }
};
