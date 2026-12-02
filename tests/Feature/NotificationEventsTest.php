<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\User;
use App\Modules\Attendance\Events\AttendanceSubmitted;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Eccd\Events\EccdEvaluationFinalized;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Events\ExpertRecommendationCreated;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Notifications\Enums\NotificationType as Type;
use App\Modules\Profiling\ParentChildLinks;
use App\Modules\SchoolYear\Actions\ActivateSchoolYear;
use App\Modules\SchoolYear\Actions\CloseSchoolYear;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

class NotificationEventsTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use CreatesEccdFixtures;
    use RefreshDatabase;

    // Sends absence and late alerts only to active, currently linked guardians.
    public function test_attendance_submission_notifies_the_linked_guardians_for_each_mark(): void
    {
        $this->startAttendanceDay();
        $absent = $this->enrolledChild();
        $late = $this->enrolledChild();
        $absentGuardian = $this->account('parent');
        $lateGuardian = $this->account('parent');
        $unlinked = $this->account('parent');
        $inactive = $this->account('parent');
        $inactive->update(['is_active' => false]);
        $this->linkGuardian($absent, $absentGuardian);
        $this->linkGuardian($late, $lateGuardian);
        $this->linkGuardian($late, $inactive);
        $retired = $this->linkGuardian($absent, $unlinked);
        app(ParentChildLinks::class)->unlinkGuardian($absent, $retired);
        $absent->update(['parent_id' => $unlinked->id]);

        $sheet = $this->publish([$absent->id => ['status' => 'Absent'], $late->id => ['status' => 'Late', 'arrival_time' => '08:50']]);
        AttendanceSubmitted::dispatch($sheet);

        $this->assertRecipients(Type::ChildAbsent, $absentGuardian);
        $this->assertRecipients(Type::ChildLate, $lateGuardian);
        $this->assertDatabaseHas('notifications', ['subject_id' => (string) $absent->id, 'type' => Type::ChildAbsent->notificationClass()]);
    }

    // Honors per-user opt-outs and the center-wide attendance alert switch.
    public function test_attendance_preferences_and_center_switch_stop_alerts(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        $this->actingAs($parent)->put(route('notifications.settings.update'), ['enabled' => ['child_absent' => '0']])
            ->assertRedirectToRoute('notifications.settings.edit');

        $this->actingAs($this->worker);
        $this->publish([$child->id => ['status' => 'Absent']]);
        $this->assertRecipients(Type::ChildAbsent);

        $admin = $this->account('super_admin');
        $settings = app(\App\Modules\SchoolYear\CenterSettings::class)->values();
        $this->actingAs($admin)->put(route('admin.center-settings.update'), array_replace($settings, ['notify_guardians_attendance' => '0']))
            ->assertRedirectToRoute('admin.center-settings.edit')->assertSessionHasNoErrors();
        $this->travel(1)->days();
        $this->actingAs($this->worker);
        $this->publish([$child->id => ['status' => 'Late', 'arrival_time' => '08:50']]);
        $this->assertRecipients(Type::ChildLate);
    }

    // Alerts only active Super Admins when the CDW files a correction.
    public function test_requesting_a_correction_notifies_super_admins(): void
    {
        $this->startAttendanceDay();
        $admin = $this->account('super_admin');
        $inactive = $this->account('super_admin');
        $inactive->update(['is_active' => false]);
        $this->account('teacher');

        $this->submitCorrection();

        $this->assertRecipients(Type::CorrectionRequested, $admin);
    }

    // Alerts the requesting CDW after a reviewed correction.
    public function test_reviewing_a_correction_notifies_the_requesting_cdw(): void
    {
        $this->startAttendanceDay();
        $correction = $this->submitCorrection();
        $this->account('teacher');
        $this->actingAs($this->account('super_admin'))->post(route('admin.attendance.corrections.reject', $correction), [
            'review_note' => 'Verify original sign-in.',
        ])->assertRedirect();

        $this->assertRecipients(Type::CorrectionReviewed, $this->worker);
        $item = $this->worker->notifications()->where('type', Type::CorrectionReviewed->notificationClass())->sole();
        $this->actingAs($this->worker)->post(route('notifications.open', $item->id))
            ->assertRedirectToRoute('teacher.attendance.corrections.show', $correction->attendance_id);
    }

    // Sends the finalized assessment only to the child's current guardian accounts.
    public function test_finalized_eccd_links_to_the_parents_plain_language_assessment(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        $this->account('parent');
        $evaluation = $this->storedEccdEvaluation($child);

        EccdEvaluationFinalized::dispatch($evaluation);

        $this->assertRecipients(Type::EccdFinalized, $parent);
        $notice = $parent->notifications()->sole();
        $this->actingAs($parent)->post(route('notifications.open', $notice->id))
            ->assertRedirect(route('parent.milestones.index', ['child_id' => $child->id, 'evaluation_id' => $evaluation->id]).'#evaluation-'.$evaluation->id);
        $this->get(route('parent.milestones.index', ['child_id' => $child->id]))
            ->assertOk()->assertSee('id="evaluation-'.$evaluation->id.'"', false);
    }

    // Notifies the assigned CDW for every recommendation and supervisors for official rules.
    public function test_official_recommendations_reach_super_admins_and_exclude_the_manual_actor(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $supervisor = $this->account('super_admin');
        $actor = $this->account('super_admin');
        $inactive = $this->account('super_admin');
        $inactive->update(['is_active' => false]);
        $this->account('teacher');
        $official = $this->recommendation($child->id, 'ECCD-01');
        ExpertRecommendationCreated::dispatch($official, $actor->id);
        $this->assertRecipients(Type::RecommendationCreated, $this->worker, $supervisor);

        $draft = $this->recommendation($child->id, 'ATT-01');
        ExpertRecommendationCreated::dispatch($draft);
        $this->assertSame(2, $this->worker->notifications()->count());
        $this->assertSame(1, $supervisor->notifications()->count());
    }

    // Notifies only the CDW who filed the reviewed account intake.
    public function test_reviewing_account_intake_notifies_the_requesting_cdw(): void
    {
        $requester = $this->account('teacher');
        $this->account('teacher');
        $request = AccountRequest::create([
            'requested_by' => $requester->id, 'role' => 'parent', 'first_name' => 'Test',
            'last_name' => 'Guardian', 'email' => 'intake-notice@example.test',
        ]);
        $this->actingAs($this->account('super_admin'))->post(route('admin.account-requests.reject', $request), [
            'review_notes' => 'The guardian has an existing account.',
        ])->assertRedirect();

        $this->assertRecipients(Type::AccountRequestReviewed, $requester);
    }

    // Excludes the actor, inactive staff and families from school year activation notices.
    public function test_activating_a_school_year_notifies_other_active_staff(): void
    {
        [$actor, $admin, $worker] = $this->yearRecipients();
        $year = SchoolYear::create(['label' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31']);
        app(ActivateSchoolYear::class)->execute($actor, $year);

        $this->assertRecipients(Type::SchoolYearActivated, $admin, $worker);
    }

    // Sends closure notices using the same staff visibility rules.
    public function test_closing_a_school_year_notifies_other_active_staff(): void
    {
        [$actor, $admin, $worker] = $this->yearRecipients();
        $year = $this->createActiveSchoolYear();
        app(CloseSchoolYear::class)->execute($actor, $year);

        $this->assertSame(SchoolYearStatus::Closed, $year->fresh()->status);
        $this->assertRecipients(Type::SchoolYearClosed, $admin, $worker);
    }

    // Confirms rolled-back domain changes never produce notifications.
    public function test_notification_events_wait_for_commit_and_drop_rolled_back_updates(): void
    {
        $worker = $this->account('teacher');
        $admin = $this->account('super_admin');
        DB::beginTransaction();
        app(CloseSchoolYear::class)->execute($admin, $this->createActiveSchoolYear());
        $this->assertSame(0, $worker->notifications()->count());
        DB::rollBack();
        $this->assertSame(0, $worker->notifications()->count());
    }

    // Creates an ordinary submitted record and requests a correction through the CDW route.
    private function submitCorrection(): AttendanceCorrection
    {
        $child = $this->enrolledChild();
        $record = $this->publish([$child->id => ['status' => 'Present']])->records()->sole();
        $this->post(route('teacher.attendance.corrections.store', $record), [
            'status' => 'Absent', 'reason' => 'Checked the original attendance sheet.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        return AttendanceCorrection::sole();
    }

    // Stores a recommendation with the real rule snapshot for the current section.
    private function recommendation(int $studentId, string $code): ExpertRecommendation
    {
        $rule = ExpertRule::query()->where('code', $code)->sole();

        return ExpertRecommendation::create([
            'student_id' => $studentId, 'rule_id' => $rule->id, 'rule_snapshot' => $rule->snapshot(),
            'rule_version' => $rule->version, 'school_year_id' => $this->year->id, 'section_id' => $this->section->id,
            'severity' => $rule->severity, 'facts_snapshot' => [], 'status' => RecommendationStatus::Pending,
            'trigger' => Trigger::Manual,
        ]);
    }

    // Creates users with contrasting roles and activation states for school year events.
    private function yearRecipients(): array
    {
        $actor = $this->account('super_admin');
        $admin = $this->account('super_admin');
        $worker = $this->account('teacher');
        $this->account('teacher')->update(['is_active' => false]);
        $this->account('parent');
        $this->account('student');

        return [$actor, $admin, $worker];
    }

    // Verifies the complete set of recipients for a notification type.
    private function assertRecipients(Type $type, User ...$users): void
    {
        $actual = DB::table('notifications')->where('type', $type->notificationClass())->pluck('notifiable_id')->all();
        $this->assertEqualsCanonicalizing(array_column($users, 'id'), $actual);
    }
}
