<?php

namespace App\Modules\Attendance\Actions;

use App\Models\Attendance;
use App\Models\User;
use App\Modules\Attendance\Events\CorrectionReviewed;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReviewAttendanceCorrection
{
    // Receives the audit writer for an attendance decision.
    public function __construct(private RecordAudit $audit) {}

    // Decides a pending correction and applies an approval in the same transaction as its audit.
    public function execute(User $admin, AttendanceCorrection $correction, CorrectionStatus $decision, ?string $note): void
    {
        Gate::forUser($admin)->authorize('review', AttendanceCorrection::class);

        // Locks and modifies the domain record as one transaction.
        DB::transaction(function () use ($admin, $correction, $decision, $note): void {
            $record = Attendance::query()->lockForUpdate()->findOrFail($correction->attendance_id);
            $current = $record->corrections()->lockForUpdate()->findOrFail($correction->id);
            abort_if($current->status !== CorrectionStatus::Pending, 409, __('attendance.errors.decided'));

            if ($decision === CorrectionStatus::Approved) {
                $this->apply($admin, $record, $current);
            }

            $before = $current->only(['status', 'reviewed_at', 'reviewed_by', 'review_note']);
            $current->update(['status' => $decision, 'reviewed_at' => now(), 'reviewed_by' => $admin->id, 'review_note' => $note]);
            $action = $decision === CorrectionStatus::Approved ? AuditAction::AttendanceCorrectionApproved : AuditAction::AttendanceCorrectionRejected;
            $this->audit->record($admin, $action, AttendanceCorrection::class, $current->id,
                $before, $current->only(['status', 'reviewed_at', 'reviewed_by', 'review_note']) + ['attendance_id' => $record->id]);
            CorrectionReviewed::dispatch($current, $admin->id);
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Applies the proposed values and records the old and new proof references.
    private function apply(User $admin, Attendance $record, AttendanceCorrection $correction): void
    {
        abort_if($record->recordedStatus() !== $correction->from_status || $record->arrival_time !== $correction->from_arrival_time
            || $record->proof_path !== $correction->from_proof_path,
            409, __('attendance.errors.stale_correction'));

        if ($correction->to_status === AttendanceStatus::Excused && $correction->proof_path === null
            && config('kidlink.attendance.excused_proof_required')) {
            throw ValidationException::withMessages(['proof' => __('attendance.errors.proof_required')]);
        }

        $before = $record->correctionSnapshot();
        $record->update([
            'status' => $correction->to_status->value,
            'arrival_time' => $correction->to_arrival_time,
            'reason' => $correction->to_status === AttendanceStatus::Excused ? $correction->reason : null,
            'proof_path' => $correction->proof_path,
            'corrected_at' => now(),
        ]);
        $this->audit->record($admin, AuditAction::AttendanceCorrected, Attendance::class, $record->id,
            $before, $record->correctionSnapshot() + ['correction_id' => $correction->id]);
    }
}
