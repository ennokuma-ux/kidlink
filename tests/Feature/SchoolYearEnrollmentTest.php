<?php

namespace Tests\Feature;

use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Enrollment\Enums\Eligibility;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Enums\SectionSession;
use App\Modules\SchoolYear\Models\CenterSetting;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class SchoolYearEnrollmentTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Rejects interactive enrollment when a year exists only as a draft.
    public function test_enrollment_requires_an_active_school_year(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        SchoolYear::create(['label' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31']);

        $this->actingAs($worker)->get(route('children.enrollments.create', $child))->assertOk()
            ->assertSee(__('enrollment.errors.active_year'));
        $this->post(route('children.enrollments.store', $child), [])->assertSessionHasErrors('school_year');
        $this->assertDatabaseCount('enrollments', 0);
    }

    // Warns about age on the first day and records a supplied exception reason.
    public function test_center_age_range_warns_but_allows_a_documented_exception(): void
    {
        $worker = $this->account('teacher');
        $year = $this->createActiveSchoolYear();
        $child = $this->child($worker, attributes: ['date_of_birth' => '2023-06-02']);
        $this->addCompleteGuardian($child);
        CenterSetting::findOrFail('enrollment_age_min_months')->forceFill(['value' => 36])->save();

        $this->actingAs($worker)->get(route('children.enrollments.create', $child))->assertOk()->assertSee('35 months old');
        $this->post(route('children.enrollments.store', $child), ['session' => 'morning'])
            ->assertSessionHasErrors('eligibility_reason');
        $this->assertDatabaseCount('enrollments', 0);

        $this->post(route('children.enrollments.store', $child), [
            'session' => 'morning', 'eligibility_reason' => 'Approved transition from home care',
        ])->assertSessionHasNoErrors();

        $record = Enrollment::sole();
        $this->assertEquals($year->id, $record->school_year_id);
        $this->assertSame(35, $record->age_months_at_start);
        $this->assertSame(Eligibility::BelowRange, $record->eligibility);
        $this->assertSame('Approved transition from home care', $record->eligibility_reason);
    }

    // Chooses an age-matching section in the active year and enforces unique enrollment.
    public function test_age_placement_uses_the_active_year_and_the_workers_sections(): void
    {
        $year = $this->createActiveSchoolYear();
        $previous = SchoolYear::create([
            'label' => '2025-2026', 'starts_on' => '2025-06-01', 'ends_on' => '2026-05-31', 'status' => SchoolYearStatus::Closed,
        ]);
        $worker = $this->account('teacher');
        $other = $this->account('teacher');
        $child = $this->child($worker);
        $previousSection = $this->section($previous, $worker);
        $otherSection = $this->section($year, $other, ['name' => 'Other classroom']);
        $section = $this->section($year, $worker);
        $this->addCompleteGuardian($child);
        $url = route('children.enrollments.store', $child);

        $this->actingAs($worker)->get(route('children.enrollments.create', $child))->assertOk()
            ->assertSee('name="school_year_id"', false)->assertSee('value="'.$year->id.'" selected', false);
        $this->post($url, ['school_year_id' => $previous->id])->assertSessionHasErrors('school_year');
        $this->assertDatabaseCount('enrollments', 0);
        $this->actingAs($worker)->post($url, ['section_id' => $previousSection->id])->assertSessionHasErrors('section_id');
        $this->post($url, ['section_id' => $otherSection->id])->assertSessionHasErrors('section_id');
        $this->post($url, ['section_id' => $section->id, 'session' => 'afternoon'])->assertSessionHasErrors('session');

        $this->post($url, [
            'birth_order' => 2, 'siblings_count' => 3, 'facility_street' => '10 Rizal Street',
            'participation' => 'cash', 'participation_amount' => '300.00',
            'past_eccd_experience' => [['service_type' => 'Community', 'service' => 'Child minding', 'from' => '2025-01-01', 'to' => '2025-03-01']],
            'breastfeeding' => 'mixed', 'breastfeeding_months' => 8, 'supplementary_feeding' => true,
            'supplementary_feeding_days' => 12, 'has_disability' => false, 'listahanan' => true, 'pantawid_household_id' => '00123',
        ])->assertSessionHasNoErrors();

        $record = Enrollment::sole();
        $this->assertSame(46, $record->age_months_at_start);
        $this->assertEquals($section->id, $record->section_id);
        $this->assertSame(SectionSession::Morning, $record->session);
        $this->assertSame('Sunflowers', $child->fresh()->class_name);
        $this->assertSame('00123', $record->pantawid_household_id);
        $this->assertSame('Child minding', $record->past_eccd_experience[0]['service']);
        $this->get(route('children.enrollments.index', $child))->assertOk()->assertSee('2026-2027');
        $this->get(route('children.enrollments.show', [$child, $record]))->assertOk()->assertSee('00123');
        $this->get(route('children.enrollments.edit', [$child, $record]))->assertOk()->assertSee('Sunflowers');
        $this->post($url, [])->assertSessionHasErrors('school_year');
        $this->assertDatabaseCount('enrollments', 1);
    }

    // Requires a status reason and records both the old and new values in the audit log.
    public function test_dropout_and_transfer_status_changes_are_audited(): void
    {
        $year = $this->createActiveSchoolYear();
        $worker = $this->account('teacher');
        $this->section($year, $worker);
        $child = $this->child($worker);
        $this->addCompleteGuardian($child);
        $this->actingAs($worker)->post(route('children.enrollments.store', $child), ['enrolled_on' => $year->starts_on])->assertSessionHasNoErrors();
        $record = Enrollment::sole();
        $url = route('children.enrollments.update', [$child, $record]);

        $this->put($url, ['status' => 'dropped_out'])->assertSessionHasErrors('status_reason');
        $this->put($url, ['status' => 'dropped_out', 'status_reason' => 'Illness'])->assertSessionHasNoErrors();
        $this->put($url, ['status_reason' => ''])->assertSessionHasErrors('status_reason');
        $this->put($url, ['status' => 'transferred', 'status_reason' => 'Moved municipality'])->assertSessionHasNoErrors();

        $this->assertSame(EnrollmentStatus::Transferred, $record->fresh()->status);
        $audits = AuditLog::query()->where('action', AuditAction::EnrollmentStatusChanged->value)->orderBy('id')->get();
        $this->assertCount(2, $audits);
        $this->assertSame('continuing', $audits[0]->before['status']);
        $this->assertSame('Illness', $audits[1]->before['status_reason']);
        $this->assertSame(['status' => 'transferred', 'status_reason' => 'Moved municipality'], $audits[1]->after);
        $this->assertEquals($worker->id, $audits[1]->user_id);
    }

    // Combines school-year, section, status and eligibility filters before pagination.
    public function test_the_admin_year_list_applies_all_filters_in_sql(): void
    {
        config(['kidlink.enrollment.page_size' => 1]);
        $admin = $this->account('super_admin');
        $year = $this->createActiveSchoolYear();
        $section = $this->section($year);
        $keep = $this->child(attributes: ['first_name' => 'OnlyMatch']);
        $hide = $this->child(attributes: ['first_name' => 'DifferentStatus']);
        $this->addCompleteGuardian($keep);
        $this->addCompleteGuardian($hide);
        $this->actingAs($admin);
        $this->post(route('children.enrollments.store', $keep), [
            'section_id' => $section->id, 'status' => 'graduated',
        ])->assertSessionHasNoErrors();
        $this->post(route('children.enrollments.store', $hide), ['section_id' => $section->id])->assertSessionHasNoErrors();

        $this->get(route('admin.school-years.enrollments.index', [$year, 'section_id' => $section->id, 'status' => 'graduated', 'eligibility' => 'eligible']))
            ->assertOk()->assertSee('OnlyMatch')->assertDontSee('DifferentStatus');
    }
}
