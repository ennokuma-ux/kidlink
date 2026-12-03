<?php

namespace Tests\Feature;

use App\Modules\SchoolYear\Models\Section;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

final class SectionAgeNamesTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Shows the age group as the section name and keeps another name only to tell same-age sections apart.
    public function test_sections_are_named_by_their_age_group(): void
    {
        $year = $this->createActiveSchoolYear();
        $younger = $this->section($year, attributes: ['name' => '2-3 years old', 'age_min_months' => 24, 'age_max_months' => 35]);
        $morning = $this->section($year, attributes: ['name' => 'Morning', 'age_min_months' => 36, 'age_max_months' => 59]);
        $custom = $this->section($year, attributes: ['name' => 'Bridge', 'age_min_months' => 36, 'age_max_months' => 47]);

        $this->assertSame('2 - 3 years old', $younger->display_name);
        $this->assertSame('3 years old to 4 years old and 11 months (Morning)', $morning->display_name);
        $this->assertSame('Bridge, 36-47 months', $custom->display_name);
        $this->assertSame('3 years old to 4 years old and 11 months', __('age_groups.older'));
    }

    // Renames only the single section of an age group in a year, and restores the old names on rollback.
    public function test_migration_renames_only_unambiguous_sections_and_rolls_back(): void
    {
        $year = $this->createActiveSchoolYear();
        $sunflowers = $this->section($year, attributes: ['name' => 'Sunflowers', 'age_min_months' => 24, 'age_max_months' => 35]);
        $rainbows = $this->section($year, attributes: ['name' => 'Rainbows', 'age_min_months' => 36, 'age_max_months' => 59]);
        $stars = $this->section($year, attributes: ['name' => 'Stars', 'age_min_months' => 36, 'age_max_months' => 59]);
        $migration = require database_path('migrations/2026_12_04_000001_name_sections_by_age_group.php');
        $migration->down();
        $migration->up();

        $this->assertSame('2-3 years old', $sunflowers->refresh()->name);
        $this->assertSame('2 - 3 years old', $sunflowers->display_name);
        $this->assertSame(['Rainbows', 'Stars'], [$rainbows->refresh()->name, $stars->refresh()->name]);

        $migration->down();
        $this->assertSame('Sunflowers', $sunflowers->refresh()->name);
        $this->assertFalse(Schema::hasTable('section_name_changes'));
        $migration->up();
    }

    // Seeds demo sections named by age instead of Sunflowers, Rainbows, and Stars.
    public function test_demo_sections_use_age_names(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Demo seeding is intentionally restricted to SQLite.');
        }

        $this->seed(DemoSeeder::class);
        $names = Section::query()->orderBy('id')->get()->map(fn (Section $section): string => $section->display_name)->unique()->values()->all();

        $this->assertContains('2 - 3 years old', $names);
        $this->assertContains('3 years old to 4 years old and 11 months', $names);
        $this->assertSame(0, Section::query()->whereIn('name', ['Sunflowers', 'Rainbows', 'Stars'])->count());
    }
}
