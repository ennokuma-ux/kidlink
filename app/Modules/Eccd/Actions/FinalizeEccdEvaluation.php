<?php

namespace App\Modules\Eccd\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Events\EccdEvaluationFinalized;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdChecklist;
use App\Modules\Eccd\Services\EccdScoring;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinalizeEccdEvaluation
{
    // Receives the services for the draft lock, official score tables, and audit.
    public function __construct(
        private ChangeEccdDraft $drafts,
        private EccdChecklist $checklist,
        private EccdScoring $scoring,
        private RecordAudit $audit,
    ) {}

    // Publishes the reviewed draft with the official scores and its audit entry.
    public function execute(User $actor, EccdEvaluation $evaluation, string $token): void
    {
        $this->drafts->execute($actor, $evaluation, null,
            // Rechecks the saved items and review token before calculating scores.
            function (EccdEvaluation $draft) use ($actor, $token): void {
                if (! $this->checklist->isComplete($this->checklist->progress($draft))) {
                    throw ValidationException::withMessages(['marks' => __('eccd_checklist.errors.incomplete')]);
                }

                if (! $this->checklist->matchesReview($draft, $token)) {
                    throw ValidationException::withMessages(['review_token' => __('eccd_checklist.errors.stale_review')]);
                }

                $scores = $this->scoring->domainScores($draft);
                $scaled = $scores->pluck('scaled');
                $sum = $scaled->containsStrict(null) ? null : (int) $scaled->sum();
                $standard = $sum === null ? null : $this->scoring->standard($draft->instrument, $sum);
                $band = $this->scoring->interpretation(ScoreType::Standard, $standard);
                $results = [
                    'status' => EvaluationStatus::Finalized->value,
                    'finalized_at' => now(),
                    'finalized_by' => $actor->id,
                    'sum_scaled' => $sum,
                    'standard_score' => $standard,
                    'interpretation_band' => $band?->id,
                    'needs_referral' => $this->scoring->needsReferral($scaled, $standard),
                ];

                $rows = [];
                foreach ($scores as $score) {
                    $rows[] = ['evaluation_id' => $draft->id, ...(array) $score];
                }

                DB::table('eccd_domain_scores')->insert($rows);
                $draft->update($results);
                $this->audit->record($actor, AuditAction::EccdFinalized, EccdEvaluation::class, $draft->id,
                    ['status' => EvaluationStatus::Draft->value], $results + ['domain_scores' => $scores->all()]);
                EccdEvaluationFinalized::dispatch($draft);
            });
    }
}
