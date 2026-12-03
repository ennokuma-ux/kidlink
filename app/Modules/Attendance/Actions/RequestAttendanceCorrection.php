<?php

namespace App\Modules\Attendance\Actions;

use App\Models\Attendance;
use App\Models\User;
use App\Modules\Attendance\Events\CorrectionRequested;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\SchoolYear\CenterSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RequestAttendanceCorrection
{
    // Receives the validation, center settings and audit services for a proposal.
    public function __construct(private AttendanceMarks $marks, private CenterSettings $settings, private RecordAudit $audit, private AttendanceProof $proofs) {}

    // Files a pending correction with the current mark and the worker's proposed values.
    public function execute(User $worker, Attendance $attendance, array $input): void
    {
        $status = AttendanceStatus::from($input['status']);
        $uploads = $status === AttendanceStatus::Excused && isset($input['proof']) ? ['proof' => $input['proof']] : [];
        $correction = $this->proofs->withUploads($uploads,
            // Files the proposal only after any supplied image is stored privately.
            fn (array $paths): AttendanceCorrection => $this->save($worker, $attendance, $status, $input, $paths['proof'] ?? null));

        CorrectionRequested::dispatch($correction);
    }

    // Locks the published mark while validating and recording the proposed correction.
    private function save(User $worker, Attendance $attendance, AttendanceStatus $status, array $input, ?string $proof): AttendanceCorrection
    {
        return DB::transaction(
            // Records the proposal, original proof reference and audit entry together.
            function () use ($worker, $attendance, $status, $input, $proof): AttendanceCorrection {
                $record = Attendance::query()->lockForUpdate()->findOrFail($attendance->id);
                Gate::forUser($worker)->authorize('requestCorrection', $record);
                abort_if($record->corrections()->pending()->exists(), 409, __('attendance.errors.pending'));

                $proposal = $this->marks->values($status, $input, $this->settings->values()['attendance_late_cutoff'],
                    proof: $proof ?? $record->proof_path);
                if ($proposal == $record->only(['status', 'arrival_time', 'reason', 'proof_path'])) {
                    throw ValidationException::withMessages(['status' => __('attendance.errors.no_change')]);
                }

                $correction = $record->corrections()->create([
                    'requested_by' => $worker->id,
                    'from_status' => $record->recordedStatus(),
                    'to_status' => $status,
                    'from_arrival_time' => $record->arrival_time,
                    'to_arrival_time' => $proposal['arrival_time'],
                    'reason' => $input['reason'],
                    'from_proof_path' => $record->proof_path,
                    'proof_path' => $proposal['proof_path'],
                ]);
                $this->audit->record($worker, AuditAction::AttendanceCorrectionRequested, AttendanceCorrection::class, $correction->id,
                    $record->correctionSnapshot(), $proposal + ['correction_status' => $correction->status->value,
                        'attendance_id' => $record->id, 'request_reason' => $correction->reason]);
                return $correction;
            }, config('kidlink.school_year.transaction_attempts'));
    }
}
