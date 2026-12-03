<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Events\AttendanceSubmitted;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class AttendanceSubmissionTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Prepares the assigned roster and its active-year calendar.
    protected function setUp(): void
    {
        parent::setUp();
        config(['kidlink.media.disk' => 'local']);
        Storage::fake('local');
        $this->startAttendanceDay();
    }

    // Publishes only the reviewed marks and refuses every direct write to the submitted sheet.
    public function test_review_then_submit_locks_every_direct_write_route(): void
    {
        $present = $this->enrolledChild(attributes: ['first_name' => 'Nika']);
        $late = $this->enrolledChild(attributes: ['first_name' => 'Lani']);
        $absent = $this->enrolledChild(attributes: ['first_name' => 'Cami']);
        $excused = $this->enrolledChild(attributes: ['first_name' => 'Luz']);
        Event::fake([AttendanceSubmitted::class]);

        $marks = [
            $present->id => ['status' => 'Present'],
            $late->id => ['status' => 'Late', 'arrival_time' => '08:45'],
            $absent->id => ['status' => 'Absent'],
            $excused->id => ['status' => 'Excused', 'reason' => 'Medical visit', 'proof' => UploadedFile::fake()->image('proof.jpg')],
        ];
        $this->put(route('teacher.attendance.draft.save'), $this->draft($marks) + ['review' => true])->assertRedirect();
        $sheet = AttendanceSheet::sole();
        $this->assertDatabaseCount('attendance', 0);
        $this->assertSame(SheetStatus::Draft, $sheet->status);
        $this->assertDatabaseHas('audit_logs', ['action' => AuditAction::AttendanceDraftSaved->value, 'user_id' => $this->worker->id]);
        Event::assertNotDispatched(AttendanceSubmitted::class);

        $review = $this->get(route('teacher.attendance.sheets.review', $sheet))
            ->assertOk()->assertSee('Lani Rivera')->assertSee('Cami Rivera')->assertSee(__('attendance.locked_consequence'));
        $this->assertEquals(['Absent' => 1, 'Excused' => 1, 'Late' => 1, 'Present' => 1], $review->viewData('counts')->all());
        $publish = ['review_token' => $review->viewData('reviewToken')];
        $this->post(route('teacher.attendance.sheets.submit', $sheet), $publish)->assertRedirectToRoute('teacher.attendance.sheets.show', $sheet);

        $this->assertSame(SheetStatus::Submitted, $sheet->refresh()->status);
        $this->assertSame($this->worker->id, $sheet->submitted_by);
        $this->assertNotNull($sheet->submitted_at);
        $this->assertDatabaseCount('attendance', 4);
        $this->assertDatabaseHas('attendance', ['student_id' => $late->id, 'attendance_sheet_id' => $sheet->id, 'status' => 'Late', 'arrival_time' => '08:45:00']);
        $this->assertDatabaseHas('attendance', ['student_id' => $excused->id, 'status' => 'Excused', 'reason' => 'Medical visit']);
        Event::assertDispatchedTimes(AttendanceSubmitted::class, 1);
        $audit = AuditLog::query()->where('action', AuditAction::AttendanceSubmitted->value)->sole();
        $this->assertSame('draft', $audit->before['status']);
        $this->assertSame('submitted', $audit->after['status']);
        $this->assertSame(4, $audit->after['record_count']);

        $published = Attendance::query()->orderBy('id')->get()->toArray();
        $rewrite = $this->draft([$present->id => ['status' => 'Absent']]);
        $this->putJson(route('teacher.attendance.draft.save'), $rewrite)->assertConflict();
        $this->postJson(route('teacher.attendance.store'), $rewrite)->assertConflict();
        $this->postJson(route('teacher.attendance.store'), ['date' => today()->toDateString(), 'attendance' => [$present->id => 'Absent']])
            ->assertUnprocessable()->assertJsonValidationErrors(['section_id', 'marks']);
        $this->postJson(route('teacher.attendance.sheets.submit', $sheet), $publish)->assertConflict();
        $this->get(route('teacher.attendance.sheets.review', $sheet))->assertConflict();
        $this->patchJson(route('teacher.attendance.sheets.show', $sheet), $rewrite)->assertMethodNotAllowed();
        $this->deleteJson(route('teacher.attendance.sheets.show', $sheet))->assertMethodNotAllowed();
        $this->assertSame($published, Attendance::query()->orderBy('id')->get()->toArray());
        Event::assertDispatchedTimes(AttendanceSubmitted::class, 1);

        $this->get(route('teacher.attendance.index'))->assertRedirectToRoute('teacher.attendance.sheets.show', $sheet);
        $this->get(route('teacher.attendance.sheets.show', $sheet))->assertOk()
            ->assertSee(__('attendance.request_correction'))->assertDontSee(__('attendance.save'));
    }

    // Proves private drafts never appear in parent data or the analytics attendance series.
    public function test_drafts_are_invisible_to_parents_and_analytics_until_publication(): void
    {
        $parent = $this->account('parent');
        $child = $this->enrolledChild();
        $this->linkGuardian($child, $parent);
        $this->withCookie('kidlink_device_token', 'attendance-parent-test');
        $analytics = app(AnalyticsService::class);
        $marks = [$child->id => ['status' => 'Late', 'arrival_time' => '08:45']];
        $this->put(route('teacher.attendance.draft.save'), $this->draft($marks))->assertRedirect()->assertSessionHasNoErrors();

        $before = $this->actingAs($parent)->get(route('parent.attendance.index'))->assertOk()->assertSee(__('parent_ui.no_attendance_month'));
        $this->assertSame(0, $before->viewData('total'));
        $this->assertDatabaseCount('attendance', 0);
        $this->assertSame(0, $analytics->attendanceRateTrend([$child->id], 1)[0]['late']);

        $this->actingAs($this->worker)->publish($marks);
        $after = $this->actingAs($parent)->get(route('parent.attendance.index'))->assertOk();
        $this->assertSame(1, $after->viewData('late'));
        $this->assertSame(0, $after->viewData('present'));
        $this->assertSame(1, $analytics->attendanceRateTrend([$child->id], 1)[0]['late']);
    }

    // Checks calendar date, grace and no-class restrictions before any draft can be saved.
    public function test_future_outside_year_beyond_grace_weekend_and_calendar_closures_are_refused(): void
    {
        $child = $this->enrolledChild();
        $marks = [$child->id => ['status' => 'Present']];
        foreach ([
            '2026-06-11' => __('attendance.errors.future'),
            '2026-05-29' => __('attendance.errors.outside_year'),
            '2026-06-09' => __('attendance.errors.grace', ['days' => 0]),
        ] as $date => $message) {
            $this->putJson(route('teacher.attendance.draft.save'), $this->draft($marks, date: $date))
                ->assertUnprocessable()->assertJsonPath('errors.date.0', $message);
        }

        $this->centerSetting('attendance_grace_days', 4);
        $this->year->calendarDays()->create(['date' => '2026-06-09', 'title' => 'Holiday', 'type' => 'holiday']);
        $this->year->calendarDays()->create(['date' => '2026-06-08', 'title' => 'No class', 'type' => 'no_class']);
        foreach (['2026-06-07', '2026-06-08', '2026-06-09'] as $date) {
            $this->putJson(route('teacher.attendance.draft.save'), $this->draft($marks, date: $date))
                ->assertUnprocessable()->assertJsonPath('errors.date.0', __('attendance.errors.school_day'));
            $this->get(route('teacher.attendance.index', ['date' => $date]))
                ->assertOk()->assertSee(__('attendance.errors.school_day'))->assertDontSee(__('attendance.save'));
        }
        $this->assertDatabaseCount('attendance_sheets', 0);
    }

    // Allows the last grace date when a calendar event still permits classes.
    public function test_configured_grace_allows_an_earlier_school_day(): void
    {
        $child = $this->enrolledChild();
        $this->centerSetting('attendance_grace_days', 2);
        $this->year->calendarDays()->create(['date' => '2026-06-08', 'title' => 'Center program', 'type' => 'event']);

        $sheet = $this->publish([$child->id => ['status' => 'Present']], '2026-06-08');

        $this->assertSame('2026-06-08', $sheet->date->toDateString());
        $this->assertDatabaseCount('attendance', 1);
    }

    // Keeps the active-school-year gate on draft, review and submission after closure.
    public function test_recording_and_submission_require_an_active_year(): void
    {
        $child = $this->enrolledChild();
        $draft = $this->draft([$child->id => ['status' => 'Present']]);
        $this->put(route('teacher.attendance.draft.save'), $draft)->assertRedirect();
        $sheet = AttendanceSheet::sole();
        $token = $this->reviewToken($sheet);
        $this->year->update(['status' => SchoolYearStatus::Closed]);

        $this->put(route('teacher.attendance.draft.save'), $draft)->assertRedirectToRoute('teacher.dashboard')->assertSessionHas('active_school_year_notice');
        $this->get(route('teacher.attendance.sheets.review', $sheet))->assertRedirectToRoute('teacher.dashboard')->assertSessionHas('active_school_year_notice');
        $this->post(route('teacher.attendance.sheets.submit', $sheet), ['review_token' => $token])
            ->assertRedirectToRoute('teacher.dashboard')->assertSessionHas('active_school_year_notice');
        $this->get(route('teacher.attendance.history'))->assertOk();
        $this->assertDatabaseCount('attendance', 0);
    }

    // Rejects forged roster IDs, dropped enrollments and children in a different section.
    public function test_only_the_continuing_section_roster_can_be_marked(): void
    {
        $other = $this->section($this->year, $this->worker, ['name' => 'Daisies']);
        $children = [
            $this->child($this->worker),
            $this->enrolledChild($other),
            $this->enrolledChild(status: EnrollmentStatus::DroppedOut),
            $this->enrolledChild(attributes: ['is_active' => false]),
        ];
        foreach ($children as $child) {
            $this->putJson(route('teacher.attendance.draft.save'), $this->draft([$child->id => ['status' => 'Present']]))
                ->assertUnprocessable()->assertJsonValidationErrors('marks');
        }
        $valid = $this->enrolledChild();
        $this->putJson(route('teacher.attendance.draft.save'), $this->draft([$valid->id.'x' => ['status' => 'Present']]))
            ->assertUnprocessable()->assertJsonValidationErrors('marks');
        $this->assertDatabaseCount('attendance_sheets', 0);
    }

    // Requires explicit marks, a time after the configured cutoff, and an excused reason.
    public function test_unmarked_children_and_invalid_mark_details_block_publication(): void
    {
        $child = $this->enrolledChild();
        $other = $this->enrolledChild(attributes: ['first_name' => 'Luz']);
        $this->centerSetting('attendance_late_cutoff', '09:10');
        $this->get(route('teacher.attendance.index'))->assertOk()->assertSee('0 of 2 marked');
        foreach ([
            [['status' => 'Late'], 'arrival_time'],
            [['status' => 'Late', 'arrival_time' => '08:45'], 'arrival_time'],
            [['status' => 'Late', 'arrival_time' => '09:10'], 'arrival_time'],
            [['status' => 'Excused'], 'reason'],
        ] as [$mark, $field]) {
            $this->putJson(route('teacher.attendance.draft.save'), $this->draft([$child->id => $mark]))
                ->assertUnprocessable()->assertJsonValidationErrors("marks.{$child->id}.{$field}");
        }
        $this->put(route('teacher.attendance.draft.save'),
            $this->draft([$child->id => ['status' => 'Late', 'arrival_time' => '09:11'], $other->id => ['status' => null]]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $sheet = AttendanceSheet::sole();
        $this->get(route('teacher.attendance.sheets.review', $sheet))
            ->assertOk()->assertSee(trans_choice('attendance.errors.unmarked', 1))->assertDontSee(__('attendance.locked_consequence'));
        $this->postJson(route('teacher.attendance.sheets.submit', $sheet), ['review_token' => 'unreviewed'])
            ->assertUnprocessable()->assertJsonValidationErrors('marks');
        $this->assertDatabaseCount('attendance', 0);
    }

    // Preserves saved marks across pages and refuses to publish a superseded review.
    public function test_paginated_drafts_survive_saving_and_the_review_must_stay_current(): void
    {
        config(['kidlink.attendance.roster_page_size' => 1]);
        $one = $this->enrolledChild(attributes: ['first_name' => 'Ava']);
        $two = $this->enrolledChild(attributes: ['first_name' => 'Bea']);
        $this->put(route('teacher.attendance.draft.save'), $this->draft([$one->id => ['status' => 'Present']]))->assertRedirect();
        $this->get(route('teacher.attendance.index', ['page' => 2]))->assertOk()->assertSee('1 of 2 marked');
        $this->put(route('teacher.attendance.draft.save'), $this->draft([$two->id => ['status' => 'Absent']]))->assertRedirect();
        $sheet = AttendanceSheet::sole();
        $this->assertSame(2, $sheet->draftMarks()->count());
        $token = $this->reviewToken($sheet);
        $this->put(route('teacher.attendance.draft.save'), $this->draft([$two->id => ['status' => 'Late', 'arrival_time' => '08:42']]))->assertRedirect();

        $this->postJson(route('teacher.attendance.sheets.submit', $sheet), ['review_token' => $token])
            ->assertUnprocessable()->assertJsonPath('errors.marks.0', __('attendance.errors.review_again'));
        $this->assertDatabaseCount('attendance', 0);
        $this->post(route('teacher.attendance.sheets.submit', $sheet), ['review_token' => $this->reviewToken($sheet)])
            ->assertRedirectToRoute('teacher.attendance.sheets.show', $sheet);
        $this->assertDatabaseHas('attendance', ['student_id' => $two->id, 'status' => 'Late']);
    }

    // Publishes missing marks even when part of the day's roster already has legacy attendance.
    public function test_a_legacy_mark_stays_locked_while_remaining_children_can_be_published(): void
    {
        $child = $this->enrolledChild();
        $other = $this->enrolledChild(attributes: ['first_name' => 'Luz']);
        $legacy = $this->legacy($child, 'Absent');
        $this->get(route('teacher.attendance.index'))->assertOk()->assertSee('One child already has published attendance');
        $this->putJson(route('teacher.attendance.draft.save'), $this->draft([$child->id => ['status' => 'Present']]))
            ->assertUnprocessable()->assertJsonPath('errors.marks.0', __('attendance.errors.already_recorded'));
        $sheet = $this->publish([$other->id => ['status' => 'Present']]);

        $this->assertSame('Absent', $legacy->refresh()->status);
        $this->assertNull($legacy->attendance_sheet_id);
        $this->assertSame($other->id, $sheet->records()->sole()->student_id);
        $this->assertSame(SheetStatus::Submitted, $sheet->status);
    }
}
