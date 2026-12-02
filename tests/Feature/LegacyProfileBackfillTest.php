<?php

namespace Tests\Feature;

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Profiling\Models\Guardian;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class LegacyProfileBackfillTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Converts recognizable years and guardian details without modifying source records.
    public function test_backfill_matches_guardians_and_years_and_rolls_back_only_its_rows(): void
    {
        $father = $this->account('parent');
        $father->update(['first_name' => 'Pedro', 'last_name' => 'Rivera']);
        $mother = $this->account('parent');
        $mother->update(['first_name' => 'Ana Maria', 'last_name' => 'Rivera']);
        $year = SchoolYear::create(['label' => '2025-2026', 'starts_on' => '2025-06-01', 'ends_on' => '2026-05-31']);
        $section = $this->section($year, attributes: ['name' => 'Lily']);

        $child = $this->child(attributes: [
            'father_name' => 'Rivera, Pedro Q.', 'father_contact' => '091000001',
            'mother_name' => 'Ana Maria Rivera', 'mother_contact' => '091000002',
            'parent_id' => $mother->id, 'academic_year' => 'SY 2025/26', 'class_name' => 'LILY',
            'enrolled_date' => '2025-06-18', 'address' => 'Original address',
        ]);
        $child->parents()->attach($father);
        $unmatched = $this->child(attributes: [
            'first_name' => 'LegacyOnly', 'academic_year' => 'Summer 2026',
            'father_contact' => 'Missing name but known contact',
        ]);

        $migration = require database_path('migrations/2026_12_02_000008_backfill_guardians_and_enrollments.php');
        $migration->up();
        $migration->up();

        $this->assertDatabaseCount('guardians', 3);
        $this->assertDatabaseCount('guardian_student', 3);
        $this->assertDatabaseCount('enrollments', 1);
        $this->assertDatabaseHas('guardians', [
            'first_name' => 'Pedro', 'middle_name' => 'Q', 'contact' => '091000001', 'user_id' => $father->id,
        ]);
        $this->assertDatabaseHas('guardians', [
            'first_name' => 'Ana Maria', 'contact' => '091000002', 'user_id' => $mother->id,
        ]);
        $motherGuardian = Guardian::where('user_id', $mother->id)->firstOrFail();
        $this->assertDatabaseHas('guardian_student', [
            'student_id' => $child->id, 'guardian_id' => $motherGuardian->id, 'relationship' => 'mother', 'is_primary' => true,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $child->id, 'school_year_id' => $year->id, 'section_id' => $section->id, 'session' => 'morning',
            'age_months_at_start' => 34,
        ]);
        $this->assertSame('2025-06-18', Enrollment::sole()->enrolled_on->toDateString());

        $this->actingAs($this->account('super_admin'))->get(route('admin.enrollments.needs-review'))
            ->assertOk()->assertSee('Summer 2026')->assertSee('LegacyOnly')->assertDontSee('SY 2025/26');
        $preserved = $this->child(attributes: ['first_name' => 'Manual']);
        $newGuardian = Guardian::create(['first_name' => 'Manual', 'last_name' => 'Guardian']);
        $preserved->guardians()->attach($newGuardian, ['relationship' => 'guardian']);
        $preserved->guardians()->attach($motherGuardian, ['relationship' => 'mother']);
        $preserved->enrollments()->create([
            'school_year_id' => $year->id, 'enrolled_on' => $year->starts_on, 'status' => 'continuing',
            'eligibility' => 'eligible', 'age_months_at_start' => 34,
        ]);

        $migration->down();

        $this->assertDatabaseMissing('enrollments', ['student_id' => $child->id]);
        $this->assertDatabaseHas('enrollments', ['student_id' => $preserved->id]);
        $this->assertDatabaseCount('guardians', 2);
        $this->assertDatabaseCount('guardian_student', 2);
        $this->assertDatabaseHas('students', ['id' => $child->id, 'address' => 'Original address', 'father_name' => 'Rivera, Pedro Q.', 'academic_year' => 'SY 2025/26']);
        $this->assertDatabaseHas('students', ['id' => $unmatched->id, 'father_contact' => 'Missing name but known contact']);
        $this->assertDatabaseHas('parent_student', ['student_id' => $child->id, 'parent_id' => $father->id]);
    }

    // Reverses the new schema on SQLite while retaining the tables and columns it extended.
    public function test_the_new_schema_migrations_are_reversible(): void
    {
        $profiles = require database_path('migrations/2026_12_02_000006_add_child_profile_and_guardians.php');
        $enrollments = require database_path('migrations/2026_12_02_000007_create_enrollments.php');
        $previews = require database_path('migrations/2026_12_02_000009_create_enrollment_csv_previews.php');
        $files = array_filter(glob(database_path('migrations/*.php')), fn (string $path) => basename($path) > '2026_12_02_000009_create_enrollment_csv_previews.php');
        rsort($files);
        $later = array_map(fn (string $path) => require $path, $files);

        foreach ($later as $migration) {
            $migration->down();
        }
        $previews->down();
        $enrollments->down();
        $profiles->down();

        $this->assertFalse(Schema::hasTable('guardians'));
        $this->assertFalse(Schema::hasTable('enrollments'));
        $this->assertFalse(Schema::hasTable('enrollment_imports'));
        $this->assertFalse(Schema::hasColumn('students', 'photo_path'));
        $this->assertTrue(Schema::hasColumn('students', 'address'));
        $this->assertTrue(Schema::hasColumn('account_requests', 'father_name'));

        $profiles->up();
        $enrollments->up();
        $previews->up();
        foreach (array_reverse($later) as $migration) {
            $migration->up();
        }
        $this->assertTrue(Schema::hasColumns('students', ['photo_path', 'photo_consent_by', 'address']));
        $this->assertTrue(Schema::hasTable('enrollment_import_rows'));
    }
}
