<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\TestCase;

class AttendanceCorrectionTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use RefreshDatabase;

    // Prepares an active attendance section and signs in its assigned worker.
    protected function setUp(): void
    {
        parent::setUp();
        config(['kidlink.media.disk' => 'local']);
        Storage::fake('local');
        $this->startAttendanceDay();
    }

    // Publishes an approval for the parent and preserves the original values in the audit log.
    public function test_approval_applies_the_request_and_parents_see_the_corrected_status(): void
    {
        $parent = $this->account('parent');
        $admin = $this->account('super_admin');
        $child = $this->enrolledChild();
        $this->linkGuardian($child, $parent);
        $sheet = $this->publish([$child->id => ['status' => 'Absent']]);
        $record = $sheet->records()->sole();
        $before = $record->correctionSnapshot();

        $this->post(route('teacher.attendance.corrections.store', $record), ['status' => 'Late', 'arrival_time' => '08:52', 'reason' => 'Checked the sign-in register'])
            ->assertRedirectToRoute('teacher.attendance.corrections.show', $record);
        $correction = AttendanceCorrection::sole();
        $this->assertSame(CorrectionStatus::Pending, $correction->status);
        $this->assertSame($before, $record->refresh()->correctionSnapshot());
        $this->get(route('teacher.attendance.corrections.show', $record))->assertOk()
            ->assertSee('Checked the sign-in register')->assertSee(__('attendance.correction_history'));
        $this->get(route('teacher.attendance.history'))->assertOk()->assertSee('Pending (1)');

        $this->actingAs($admin)->get(route('admin.attendance.corrections.index'))->assertOk()
            ->assertSee('Checked the sign-in register')
            ->assertSee('name="review_note"', false)
            ->assertSeeInOrder([
                'data-table-body', 'bg-kl-primary text-kl-on-primary', __('attendance.approve'),
                'bg-kl-danger-container text-kl-on-danger-container', __('attendance.reject'),
            ], false);
        $this->post(route('admin.attendance.corrections.approve', $correction), ['review_note' => 'Verified against the original log'])->assertRedirect();
        $record->refresh();
        $this->assertSame('Late', $record->status);
        $this->assertSame('08:52:00', $record->arrival_time);
        $this->assertSame($this->worker->id, $record->marked_by);
        $this->assertNotNull($record->corrected_at);
        $this->assertSame(CorrectionStatus::Approved, $correction->refresh()->status);
        $this->assertSame($admin->id, $correction->reviewed_by);
        $this->assertNotNull($correction->reviewed_at);

        foreach (['approve', 'reject'] as $action) {
            $this->postJson(route('admin.attendance.corrections.'.$action, $correction))->assertConflict();
        }

        $requestAudit = AuditLog::query()->where('action', AuditAction::AttendanceCorrectionRequested->value)->sole();
        $this->assertSame('Absent', $requestAudit->before['status']);
        $this->assertSame('Late', $requestAudit->after['status']);
        $this->assertSame('pending', $requestAudit->after['correction_status']);
        $this->assertSame($this->worker->id, $requestAudit->user_id);
        $markAudit = AuditLog::query()->where('action', AuditAction::AttendanceCorrected->value)->sole();
        $this->assertSame($before, $markAudit->before);
        $this->assertSame($admin->id, $markAudit->user_id);
        $this->assertSame('Late', $markAudit->after['status']);
        $this->assertSame('08:52:00', $markAudit->after['arrival_time']);
        $this->assertNotNull($markAudit->after['corrected_at']);
        $decisionAudit = AuditLog::query()->where('action', AuditAction::AttendanceCorrectionApproved->value)->sole();
        $this->assertSame('pending', $decisionAudit->before['status']);
        $this->assertSame('approved', $decisionAudit->after['status']);
        $this->assertSame('Verified against the original log', $decisionAudit->after['review_note']);

        $response = $this->actingAs($parent)->get(route('parent.attendance.index'))->assertOk()->assertSee(__('attendance.corrected'));
        $this->assertSame(1, $response->viewData('late'));
        $this->assertSame(0, $response->viewData('absent'));
        $published = $response->viewData('attendances')->sole();
        $this->assertSame(today()->toDateString(), $published->date->toDateString());
        $this->assertNotNull($published->corrected_at);
        $response->assertSeeInOrder([today()->translatedFormat('M j, Y'), __('attendance.marks.Late'), __('attendance.corrected')]);
    }

    // Rejects a correction without changing the publication and shows the decision in history.
    public function test_rejection_keeps_the_published_record_unchanged_and_allows_a_fresh_request(): void
    {
        $child = $this->enrolledChild();
        $row = $this->publish([$child->id => ['status' => 'Present']])->records()->sole();
        $before = $row->getAttributes();
        $request = ['status' => 'Excused', 'reason' => 'Medical appointment', 'proof' => UploadedFile::fake()->image('proof.jpg')];
        $this->post(route('teacher.attendance.corrections.store', $row), $request)->assertRedirect();
        $correction = AttendanceCorrection::sole();

        $admin = $this->account('super_admin');
        $this->actingAs($admin)->post(route('admin.attendance.corrections.reject', $correction), ['review_note' => 'Please confirm the date'])->assertRedirect();
        $this->assertSame($before, $row->refresh()->getAttributes());
        $this->assertSame(CorrectionStatus::Rejected, $correction->refresh()->status);
        $this->assertSame('Please confirm the date', $correction->review_note);
        $this->assertDatabaseMissing('audit_logs', ['action' => AuditAction::AttendanceCorrected->value]);
        $audit = AuditLog::query()->where('action', AuditAction::AttendanceCorrectionRejected->value)->sole();
        $this->assertSame('pending', $audit->before['status']);
        $this->assertSame('rejected', $audit->after['status']);

        $this->actingAs($this->worker)->get(route('teacher.attendance.history'))->assertOk()->assertSee('Rejected (1)');
        $this->get(route('teacher.attendance.corrections.show', $row))->assertOk()->assertSee('Please confirm the date');
        $this->post(route('teacher.attendance.corrections.store', $row), $request)->assertRedirect();

        $pending = AttendanceCorrection::query()->pending()->sole();
        $pending->created_at = now()->subMinute();
        $pending->save();
        $queue = $this->actingAs($admin)->get(route('admin.attendance.corrections.index'))->assertOk()->viewData('corrections');
        $this->assertSame([$pending->id, $correction->id], $queue->pluck('id')->all());
        $filtered = $this->get(route('admin.attendance.corrections.index', ['status' => 'rejected', 'date' => today()->toDateString(), 'search' => 'mia']))
            ->assertOk()->viewData('corrections');
        $this->assertSame([$correction->id], $filtered->pluck('id')->all());
        $this->post(route('admin.attendance.corrections.approve', $pending))->assertRedirect();
        $this->assertSame('Medical appointment', $row->refresh()->reason);
    }

    // Requires a substantive proposal and enforces the pending limit in the app and the database.
    public function test_one_pending_request_per_record_is_enforced_by_the_index(): void
    {
        $row = $this->publish([$this->enrolledChild()->id => ['status' => 'Present']])->records()->sole();
        foreach ([
            [['status' => 'Absent'], 'reason'],
            [['status' => 'Late', 'reason' => 'Arrival recorded'], 'arrival_time'],
            [['status' => 'Present', 'reason' => 'Same value'], 'status'],
        ] as [$data, $field]) {
            $this->postJson(route('teacher.attendance.corrections.store', $row), $data)
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }

        $proposal = ['status' => 'Absent', 'reason' => 'Checked the roster'];
        $this->post(route('teacher.attendance.corrections.store', $row), $proposal)->assertRedirect();
        $this->postJson(route('teacher.attendance.corrections.store', $row), $proposal)->assertConflict();

        $this->expectException(UniqueConstraintViolationException::class);
        DB::transaction(fn () => $row->corrections()->create([
            'requested_by' => $this->worker->id, 'from_status' => 'Present', 'to_status' => 'Late', 'reason' => 'Duplicate proposal',
        ]));
    }

    // Uses the dated section's assigned worker for legacy history even after year closure.
    public function test_legacy_corrections_use_dated_placement_then_the_legacy_worker_assignment(): void
    {
        $other = $this->account('teacher');
        $placed = $this->enrolledChild();
        $placed->update(['teacher_id' => $other->id]);
        $legacy = $this->legacy($placed, 'Absent', '2026-06-01', $other);
        $unplaced = $this->legacy($this->child($this->worker), 'Present', '2026-05-29');
        $this->year->update(['status' => SchoolYearStatus::Closed]);

        $this->actingAs($other)->postJson(route('teacher.attendance.corrections.store', $legacy), ['status' => 'Present', 'reason' => 'The child was there'])
            ->assertForbidden();
        $this->actingAs($this->worker)->get(route('teacher.attendance.history', ['month' => '2026-06']))
            ->assertOk()->assertSee(route('teacher.attendance.corrections.show', $legacy));
        $this->get(route('teacher.attendance.history', ['month' => '2026-05']))
            ->assertOk()->assertSee(route('teacher.attendance.corrections.show', $unplaced));
        $this->post(route('teacher.attendance.corrections.store', $legacy), ['status' => 'Present', 'reason' => 'Verified the legacy record'])->assertRedirect();

        $this->actingAs($this->account('super_admin'))->post(route('admin.attendance.corrections.approve', AttendanceCorrection::sole()))->assertRedirect();
        $this->assertSame('Present', $legacy->refresh()->status);
        $this->assertNull($legacy->attendance_sheet_id);
        $this->assertSame($other->id, $legacy->marked_by);
    }

    // Refuses other workers and every wrong role on the draft, publication and correction routes.
    public function test_all_attendance_write_routes_enforce_the_responsible_role(): void
    {
        $child = $this->enrolledChild();
        $draft = $this->draft([$child->id => ['status' => 'Absent']]);
        $sheet = $this->publish($draft['marks']);
        $row = $sheet->records()->sole();
        $proposal = ['status' => 'Present', 'reason' => 'Checked the roster'];
        $this->post(route('teacher.attendance.corrections.store', $row), $proposal)->assertRedirect();
        $correction = AttendanceCorrection::sole();
        $workerRoutes = [
            ['PUT', route('teacher.attendance.draft.save'), $draft],
            ['POST', route('teacher.attendance.store'), $draft],
            ['POST', route('teacher.attendance.sheets.submit', $sheet), ['review_token' => 'unreviewed']],
            ['POST', route('teacher.attendance.corrections.store', $row), $proposal],
        ];
        $adminRoutes = [
            ['POST', route('admin.attendance.corrections.approve', $correction), []],
            ['POST', route('admin.attendance.corrections.reject', $correction), []],
        ];

        foreach (['teacher', 'parent', 'student', 'super_admin'] as $role) {
            $this->actingAs($this->account($role));
            foreach ($role === 'super_admin' ? $workerRoutes : [...$workerRoutes, ...$adminRoutes] as [$method, $route, $data]) {
                $this->json($method, $route, $data)->assertForbidden();
            }
        }

        $this->actingAs($this->worker);
        foreach ($adminRoutes as [$method, $route, $data]) {
            $this->json($method, $route, $data)->assertForbidden();
        }
        $this->assertSame('Absent', Attendance::sole()->status);
        $this->assertSame(CorrectionStatus::Pending, $correction->refresh()->status);
    }
}
