<?php

namespace App\Modules\Expert\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Models\ExpertRecommendation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ReviewRecommendation
{
    // Receives the audit writer shared by school record workflows.
    public function __construct(private RecordAudit $audit, private ShareRecommendation $shares) {}

    // Records a single CDW decision and its audit row in the same transaction.
    public function execute(User $actor, ExpertRecommendation $recommendation, RecommendationStatus $decision, ?string $note, bool $share = false): void
    {
        DB::transaction(
            // Locks the recommendation against concurrent reviews and inference.
            function () use ($actor, $recommendation, $decision, $note, $share): void {
                $current = ExpertRecommendation::query()->lockForUpdate()->findOrFail($recommendation->id);
                Gate::forUser($actor)->authorize('review', $current);

                if ($current->status !== RecommendationStatus::Pending) {
                    throw ValidationException::withMessages(['review_note' => __('expert.already_reviewed')]);
                }

                $current->update(['status' => $decision, 'review_note' => $note, 'reviewer_id' => $actor->id, 'reviewed_at' => now()]);
                $action = $decision === RecommendationStatus::Accepted ? AuditAction::ExpertAccepted : AuditAction::ExpertDismissed;
                $this->audit->record($actor, $action, ExpertRecommendation::class, $current->id,
                    ['status' => RecommendationStatus::Pending->value], $current->only(['status', 'review_note']));

                if ($share && $decision === RecommendationStatus::Accepted) {
                    $this->shares->shareAccepted($actor, $current);
                }
            }, config('kidlink.school_year.transaction_attempts'));
    }
}
