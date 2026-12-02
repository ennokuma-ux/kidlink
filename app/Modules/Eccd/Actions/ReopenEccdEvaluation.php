<?php

namespace App\Modules\Eccd\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdSchoolYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReopenEccdEvaluation
{
    // Receives the active-year lock and audit recorder for an administrative correction.
    public function __construct(private EccdSchoolYear $years, private RecordAudit $audit) {}

    // Returns a finalized assessment to draft and records the reason and previous scores.
    public function execute(User $actor, EccdEvaluation $evaluation, string $reason): void
    {
        // Serializes reopening with any other action that changes the evaluation.
        DB::transaction(function () use ($actor, $evaluation, $reason): void {
            $this->years->lock($evaluation->school_year_id);
            $current = EccdEvaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            Gate::forUser($actor)->authorize('reopen', $current);

            if (blank($reason)) {
                throw ValidationException::withMessages(['reason' => __('eccd_checklist.errors.reopen_reason')]);
            }

            $reset = [
                'status' => EvaluationStatus::Draft->value,
                'finalized_at' => null,
                'finalized_by' => null,
                'sum_scaled' => null,
                'standard_score' => null,
                'interpretation_band' => null,
                'needs_referral' => false,
            ];
            $before = $current->only(array_keys($reset)) + [
                'domain_scores' => $current->scores()->get(['domain_id', 'raw', 'scaled'])->toArray(),
            ];
            $before['status'] = $current->status->value;
            $current->scores()->delete();
            $current->update($reset + ['revision' => $current->revision + 1]);
            $this->audit->record($actor, AuditAction::EccdReopened, EccdEvaluation::class, $current->id, $before, $reset + ['reason' => $reason]);
        }, config('kidlink.eccd.transaction_attempts'));
    }
}
