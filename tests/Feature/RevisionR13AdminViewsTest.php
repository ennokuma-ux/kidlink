<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Severity;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\SchoolYear\Enums\AssessmentTermStatus;
use App\Modules\SchoolYear\Models\AssessmentTerm;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

final class RevisionR13AdminViewsTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Verifies submitted counts, current-week section limits, and correction ordering.
    public function test_dashboard_counts_official_attendance_and_limits_recent_corrections(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-06-10 10:00'));
        config(['kidlink.dashboard.recent_corrections' => 2, 'kidlink.dashboard.weekly_sections' => 1]);
        $admin = $this->account('super_admin');
        $worker = $this->account('teacher');
        $year = $this->createActiveSchoolYear();
        $section = $this->section($year, $worker, ['name' => 'A Room']);
        $other = $this->section($year, attributes: ['name' => 'B Room']);
        $today = $this->sheet($section, '2026-06-10');
        $earlier = $this->sheet($section, '2026-06-09');
        $draft = $this->sheet($section, '2026-06-08', SheetStatus::Draft);
        $outsideWeek = $this->sheet($section, '2026-06-07');
        $otherToday = $this->sheet($other, '2026-06-10');
        $correctionIds = [];

        foreach (['Present', 'Late', 'Excused', 'Absent'] as $status) {
            $child = $this->child($worker);
            $child->enrollments()->create([
                'school_year_id' => $year->id, 'section_id' => $section->id, 'enrolled_on' => $year->starts_on,
                'status' => 'continuing', 'age_months_at_start' => 44, 'eligibility' => 'eligible',
            ]);
            $attendance = $this->mark($today, $child, $status);
            $correctionIds[] = $attendance->corrections()->create([
                'requested_by' => $worker->id, 'from_status' => $status, 'to_status' => 'Present',
                'reason' => 'Reviewed the sign-in sheet', 'status' => $status === 'Absent' ? CorrectionStatus::Approved : CorrectionStatus::Pending,
            ])->id;
        }

        $this->mark($earlier, $child, 'Present');
        $this->mark($draft, $child, 'Present');
        $this->mark($outsideWeek, $child, 'Present');
        $this->mark($otherToday, $this->child($worker), 'Absent');

        $page = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Center Setup Checklist')->assertSee('2 of 5');
        $this->assertSame(4, $page->viewData('enrolledCount'));
        $this->assertSame(2, $page->viewData('sectionCount'));
        $this->assertSame(['attended' => 2, 'recorded' => 5], $page->viewData('todayAttendance'));
        $week = $page->viewData('weeklyAttendance')->sole();
        $this->assertSame('A Room', $week->name);
        $this->assertSame([3, 5], [(int) $week->attended, (int) $week->recorded]);
        $this->assertSame(3, $page->viewData('pendingCorrectionCount'));
        $this->assertSame([$correctionIds[2], $correctionIds[1]], $page->viewData('recentCorrections')->modelKeys());
        $this->actingAs($worker)->get(route('admin.dashboard'))->assertForbidden();
    }

    // Verifies distinct children, severity ranking, active-rule counts, and audit limits.
    public function test_dashboard_ranks_pending_rules_and_limits_audit_activity(): void
    {
        config(['kidlink.dashboard.top_rules' => 1, 'kidlink.dashboard.recent_audit_entries' => 2]);
        $admin = $this->account('super_admin');
        $year = $this->createActiveSchoolYear();
        $first = $this->child();
        $second = $this->child();
        $rules = ExpertRule::query()->orderBy('id')->limit(2)->get();
        $rules[0]->update(['active' => true]);
        $rules[1]->update(['active' => false]);
        $this->recommend($year->id, $first->id, $rules[0], Severity::High);
        $this->recommend($year->id, $first->id, $rules[0], Severity::Medium);
        $this->recommend($year->id, $second->id, $rules[0], Severity::Medium);
        $this->recommend($year->id, $first->id, $rules[1], Severity::Low);
        $this->recommend($year->id, $second->id, $rules[1], Severity::High, RecommendationStatus::Accepted);
        $old = $this->audit($admin->id, AuditAction::SchoolYearCreated, $year->id);
        $middle = $this->audit($admin->id, AuditAction::SchoolYearActivated, $year->id);
        $latest = $this->audit($admin->id, AuditAction::ExpertRun, $year->id);

        $page = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee($rules[0]->code);
        $this->assertSame(4, $page->viewData('pendingRecommendationCount'));
        $this->assertSame(ExpertRule::query()->where('active', true)->count(), $page->viewData('activeRuleCount'));
        $rule = $page->viewData('topRules')->sole();
        $this->assertSame([$rules[0]->id, 2, true], [$rule['rule']->id, $rule['children'], $rule['high']]);
        $this->assertSame([$latest->id, $middle->id], $page->viewData('recentAudit')->modelKeys());
        $this->assertNotContains($old->id, $page->viewData('recentAudit')->modelKeys());
    }

    // Checks that module chips count events across pages and preserve the selected actor.
    public function test_audit_module_chips_count_and_filter_existing_actions(): void
    {
        config(['kidlink.audit.page_size' => 1]);
        $admin = $this->account('super_admin');
        $worker = $this->account('teacher');
        $this->audit($admin->id, AuditAction::SchoolYearCreated, 1);
        $this->audit($admin->id, AuditAction::AttendanceSubmitted, 2);
        $this->audit($admin->id, AuditAction::AttendanceCorrectionApproved, 3);
        $this->audit($worker->id, AuditAction::AttendanceCorrectionRequested, 4);
        $url = route('admin.audit-logs.index', ['module' => 'attendance', 'user_id' => $admin->id]);

        $page = $this->actingAs($admin)->get($url)->assertOk()->assertSee('Activity Stream')
            ->assertSee('aria-current="page"', false);
        $counts = $page->viewData('moduleCounts');
        $this->assertSame([3, 2, 1], [$counts['all'], $counts['attendance'], $counts['school_year']]);
        $this->assertSame(2, $page->viewData('logs')->total());
        $this->assertSame(AuditAction::AttendanceCorrectionApproved, $page->viewData('logs')->items()[0]->action);
        $this->getJson(route('admin.audit-logs.index', ['module' => 'invalid']))->assertJsonValidationErrors('module');
        $this->actingAs($worker)->get($url)->assertForbidden();
    }

    // Treats the first and last calendar dates as in progress for each assessment term.
    public function test_assessment_term_status_uses_inclusive_dates(): void
    {
        $term = new AssessmentTerm(['starts_on' => '2026-06-10', 'ends_on' => '2026-08-10']);
        $this->assertSame(AssessmentTermStatus::Upcoming, $term->statusOn(CarbonImmutable::parse('2026-06-09 23:59')));
        $this->assertSame(AssessmentTermStatus::InProgress, $term->statusOn(CarbonImmutable::parse('2026-06-10')));
        $this->assertSame(AssessmentTermStatus::InProgress, $term->statusOn(CarbonImmutable::parse('2026-08-10 23:59')));
        $this->assertSame(AssessmentTermStatus::Closed, $term->statusOn(CarbonImmutable::parse('2026-08-11')));
    }

    // Creates a sheet in the section's school year with the requested publication state.
    private function sheet(\App\Modules\SchoolYear\Models\Section $section, string $date, SheetStatus $status = SheetStatus::Submitted): AttendanceSheet
    {
        return $section->attendanceSheets()->create(['school_year_id' => $section->school_year_id, 'date' => $date, 'status' => $status]);
    }

    // Stores a mark with the same date as its sheet.
    private function mark(AttendanceSheet $sheet, \App\Models\Student $child, string $status): Attendance
    {
        return $sheet->records()->create(['student_id' => $child->id, 'date' => $sheet->date, 'status' => $status]);
    }

    // Creates a recommendation at the given severity with the recorded rule snapshot.
    private function recommend(int $year, int $student, ExpertRule $rule, Severity $severity, RecommendationStatus $status = RecommendationStatus::Pending): void
    {
        ExpertRecommendation::create([
            'student_id' => $student, 'school_year_id' => $year, 'rule_id' => $rule->id,
            'rule_version' => $rule->version, 'rule_snapshot' => $rule->snapshot(), 'facts_snapshot' => [],
            'severity' => $severity, 'status' => $status, 'trigger' => Trigger::Nightly, 'subject' => $severity->value,
        ]);
    }

    // Records an event through the same attributes used by the audit writer.
    private function audit(int $actor, AuditAction $action, int $subject): AuditLog
    {
        return AuditLog::create(['user_id' => $actor, 'action' => $action, 'subject_id' => $subject, 'subject_type' => 'school_year']);
    }
}
