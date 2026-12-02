<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacySchoolYearImportTest extends TestCase
{
    use RefreshDatabase;

    // Rolls the setup migrations back newest first (later phases before them) and reapplies them.
    public function test_setup_schema_migrations_roll_back_and_reapply(): void
    {
        $setup = require database_path('migrations/2026_12_02_000002_create_school_year_setup_tables.php');
        $audit = require database_path('migrations/2026_12_02_000003_create_audit_logs_table.php');
        $indexes = require database_path('migrations/2026_12_02_000004_add_school_year_lookup_indexes.php');
        $tables = ['school_years', 'sections', 'school_calendar_days', 'center_settings', 'audit_logs'];
        $later = array_map(fn (string $file) => require database_path('migrations/'.$file), [
            '2026_12_02_000009_create_enrollment_csv_previews.php',
            '2026_12_02_000008_backfill_guardians_and_enrollments.php',
            '2026_12_02_000007_create_enrollments.php',
            '2026_12_02_000006_add_child_profile_and_guardians.php',
        ]);

        foreach ($later as $migration) {
            $migration->down();
        }
        $this->migration()->down();
        $indexes->down();
        $audit->down();
        $setup->down();
        foreach ($tables as $table) {
            $this->assertFalse(Schema::hasTable($table));
        }
        $this->assertFalse(Schema::hasIndex('account_requests', ['academic_year']));
        $this->assertTrue(Schema::hasTable('students'));
        $this->assertTrue(Schema::hasTable('account_requests'));

        $setup->up();
        $audit->up();
        $indexes->up();
        $this->migration()->up();
        foreach (array_reverse($later) as $migration) {
            $migration->up();
        }
        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
        $this->assertTrue(Schema::hasIndex('account_requests', ['academic_year']));
        $this->assertDatabaseCount('center_settings', count(config('kidlink.center.defaults')));
    }

    // Loads a new migration instance so up and down do not share in-memory state.
    private function migration(): Migration
    {
        return require database_path('migrations/2026_12_02_000005_import_legacy_school_years.php');
    }

    // Records legacy student labels before invoking the import.
    private function legacyStudents(array $labels): void
    {
        foreach ($labels as $label) {
            Student::create([
                'first_name' => 'Legacy', 'last_name' => 'Child', 'sex' => 'Male',
                'date_of_birth' => '2021-01-01', 'academic_year' => $label,
            ]);
        }
    }

    // Imports recognizable labels from both sources and reverses only imported rows.
    public function test_import_is_reversible_and_leaves_legacy_data_intact(): void
    {
        config(['kidlink.school_year.starts_on' => '07-01', 'kidlink.school_year.ends_on' => '06-30']);

        $cdw = User::create([
            'first_name' => 'Test', 'last_name' => 'CDW', 'email' => 'cdw@test.local',
            'password' => bcrypt('password123'), 'role' => 'teacher',
        ]);
        $this->legacyStudents(['2024-2025', '2024/25', 'Batch B', '', null]);
        foreach (['2024-2025', '2025-2026', '2026-2027', '2020-2022'] as $index => $label) {
            AccountRequest::create([
                'requested_by' => $cdw->id, 'role' => 'student', 'first_name' => 'Legacy', 'last_name' => 'Request',
                'email' => "legacy{$index}@test.local", 'academic_year' => $label,
            ]);
        }
        $existing = SchoolYear::create(['label' => '2026-2027', 'starts_on' => '2026-08-01', 'ends_on' => '2027-04-30']);
        $manual = SchoolYear::create(['label' => '2027-2028', 'starts_on' => '2027-07-01', 'ends_on' => '2028-06-30']);

        $this->migration()->up();
        $this->migration()->up();
        $this->assertSame(['2024-2025', '2025-2026', '2026-2027', '2027-2028'], SchoolYear::orderBy('label')->pluck('label')->all());
        $this->assertDatabaseHas('school_years', ['label' => '2024-2025', 'starts_on' => '2024-07-01', 'ends_on' => '2025-06-30', 'status' => 'draft']);
        $this->assertDatabaseHas('school_years', ['label' => '2025-2026', 'starts_on' => '2025-07-01', 'ends_on' => '2026-06-30', 'status' => 'draft']);
        $this->assertDatabaseMissing('school_years', ['status' => 'active']);
        $this->assertSame('2026-08-01', $existing->refresh()->starts_on);

        $this->migration()->down();
        $this->assertSame([$existing->id, $manual->id], SchoolYear::orderBy('id')->pluck('id')->all());
        $this->assertDatabaseCount('students', 5);
        $this->assertDatabaseCount('account_requests', 4);
        $this->assertDatabaseHas('students', ['academic_year' => '2024/25']);
    }

    // Preserves imported years that have subsequently been activated or configured.
    public function test_rollback_preserves_imported_years_in_use(): void
    {
        $this->legacyStudents(['2024-2025', '2025-2026', '2026-2027']);
        $this->migration()->up();
        SchoolYear::where('label', '2024-2025')->sole()->update(['status' => SchoolYearStatus::Active]);
        SchoolYear::where('label', '2025-2026')->sole()->sections()->create([
            'name' => 'Daisies', 'age_min_months' => 24, 'age_max_months' => 35,
        ]);

        $this->migration()->down();

        $this->assertSame(['2024-2025', '2025-2026'], SchoolYear::orderBy('label')->pluck('label')->all());
    }
}
