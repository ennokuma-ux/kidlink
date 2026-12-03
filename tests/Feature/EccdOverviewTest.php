<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Modules\Eccd\Enums\DueStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class EccdOverviewTest extends TestCase
{
    use CreatesEccdFixtures;
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Lists the same term deadlines for both booklets and retains active referrals.
    public function test_section_overview_shows_due_dates_and_referrals(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00'));
        $year = $this->createActiveSchoolYear();
        $staff = $this->account('teacher');
        $section = $this->section($year, $staff);
        $otherSection = $this->section($year, $staff, ['name' => 'Other section']);
        $infant = $this->child($staff, attributes: ['first_name' => 'Young Child', 'date_of_birth' => '2026-09-10']);
        $missed = $this->child($staff, attributes: ['first_name' => 'Missed Term', 'date_of_birth' => '2025-11-10']);
        $new = $this->child($staff, attributes: ['first_name' => 'Recent Enrollment', 'date_of_birth' => '2022-12-01']);
        $late = $this->child($staff, attributes: ['first_name' => 'Overdue Enrollment', 'date_of_birth' => '2022-11-10']);
        $reviewed = $this->child($staff, attributes: ['first_name' => 'Follow-up', 'date_of_birth' => '2022-11-10']);
        $outside = $this->child($staff, attributes: ['first_name' => 'Another Section']);

        $this->enroll($infant, $section, '2026-11-15');
        $this->enroll($missed, $section, '2026-07-01');
        $this->enroll($new, $section, '2026-12-01');
        $this->enroll($late, $section, '2026-08-26');
        $this->enroll($reviewed, $section, '2026-08-15');
        $this->enroll($outside, $otherSection, '2026-12-01');
        $termOne = $year->assessmentTerms()->firstOrFail();
        $evaluation = $this->storedEccdEvaluation($reviewed, [
            'school_year_id' => $year->id, 'assessment_term_id' => $termOne->id, 'tested_on' => '2026-09-01', 'needs_referral' => true,
        ]);

        $this->actingAs($staff)->get(route('admin.eccd.section', $section))->assertForbidden();
        $this->actingAs($this->account('super_admin'))->get(route('admin.eccd.index'))->assertOk()->assertSee('Sunflowers');
        $response = $this->get(route('admin.eccd.section', $section))->assertOk()
            ->assertSeeInOrder(['Term 1', 'Term 2', 'Term 3'])->assertSee('Report to the supervisor')
            ->assertSee(route('eccd.evaluations.results', $evaluation))->assertDontSee('Another Section');

        $rows = $response->viewData('roster')->getCollection()->keyBy('student.id');
        $this->assertSame(DueStatus::NotEnrolled, $rows[$infant->id]['terms'][0]['status']);
        $this->assertSame(DueStatus::Overdue, $rows[$missed->id]['terms'][0]['status']);
        $this->assertSame(DueStatus::Due, $rows[$new->id]['terms'][1]['status']);
        $this->assertSame(DueStatus::Overdue, $rows[$late->id]['terms'][0]['status']);
        $this->assertSame('2026-09-29', $rows[$late->id]['terms'][0]['dueBy']->toDateString());
        $this->assertSame([DueStatus::Done, DueStatus::Due, DueStatus::NotYetOpen], array_column($rows[$reviewed->id]['terms'], 'status'));
    }

    // Keeps a section from an inactive school year out of the current overview.
    public function test_a_section_from_an_inactive_year_is_not_available(): void
    {
        $this->createActiveSchoolYear();
        $past = SchoolYear::create(['label' => '2025-2026', 'starts_on' => '2025-06-01', 'ends_on' => '2026-05-31', 'status' => 'closed']);
        $section = $this->section($past);

        $this->actingAs($this->account('super_admin'))->get(route('admin.eccd.section', $section))->assertNotFound();
    }

    // Adds an active continuing placement on a known date.
    private function enroll(Student $child, Section $section, string $enrolledOn): void
    {
        $child->enrollments()->create([
            'school_year_id' => $section->school_year_id, 'section_id' => $section->id, 'enrolled_on' => $enrolledOn,
            'age_months_at_start' => 24, 'eligibility' => 'eligible', 'status' => 'continuing',
        ]);
    }
}
