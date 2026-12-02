<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Creates the school-year, section, calendar and center settings tables.
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            throw new RuntimeException(__('school_year.errors.unsupported_driver'));
        }

        // Defines dates, lifecycle stamps and provenance for imported drafts.
        Schema::create('school_years', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 9)->unique();
            $table->date('starts_on');
            $table->date('ends_on')->index();
            $table->enum('status', ['draft', 'active', 'closed'])->default('draft');
            $table->timestamp('activated_at')->nullable();
            $table->foreignId('activated_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->boolean('legacy_imported')->default(false);
            $table->timestamps();
            $table->index(['starts_on', 'id']);
        });

        DB::statement("CREATE UNIQUE INDEX school_years_one_active ON school_years (status) WHERE status = 'active'");

        // Defines one named section per school year.
        Schema::create('sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_year_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->unsignedInteger('age_min_months');
            $table->unsignedInteger('age_max_months');
            $table->enum('session', ['morning', 'afternoon', 'whole_day'])->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->foreignId('teacher_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_year_id', 'name']);
        });

        // Defines dated calendar exceptions within each school year.
        Schema::create('school_calendar_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_year_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->enum('type', ['holiday', 'no_class', 'event']);
            $table->string('title');
            $table->foreignId('created_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_year_id', 'date', 'title']);
            $table->index(['school_year_id', 'date', 'type']);
        });

        // Stores individually named center settings as JSON values.
        Schema::create('center_settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->json('value');
            $table->foreignId('updated_by')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $timestamp = now();
        $settings = [];
        foreach (config('kidlink.center.defaults') as $key => $value) {
            $settings[] = [
                'key' => $key,
                'value' => json_encode($value, JSON_THROW_ON_ERROR),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }
        DB::table('center_settings')->insert($settings);
    }

    // Removes the setup tables in foreign-key dependency order.
    public function down(): void
    {
        Schema::dropIfExists('center_settings');
        Schema::dropIfExists('school_calendar_days');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('school_years');
    }
};
