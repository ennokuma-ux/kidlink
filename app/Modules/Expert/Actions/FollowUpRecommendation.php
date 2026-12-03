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

final class FollowUpRecommendation
{
    // Receives the audit writer shared by school record workflows.
    public function __construct(private RecordAudit $audit) {}

    // Marks an accepted recommendation as followed up and audits the change in one transaction.
    public function execute(User $actor, ExpertRecommendation $recommendation, ?string $note): void
    {
        DB::transaction(
            // Locks the recommendation so a follow-up is recorded once.
            function () use ($actor, $recommendation, $note): void {
                $current = ExpertRecommendation::query()->lockForUpdate()->findOrFail($recommendation->id);
                Gate::forUser($actor)->authorize('review', $current);

                if ($current->status !== RecommendationStatus::Accepted) {
                    throw ValidationException::withMessages(['follow_up_note' => __('expert.follow_up_accept_first')]);
                }

                $current->update([
                    'status' => RecommendationStatus::FollowedUp, 'follow_up_note' => $note,
                    'followed_up_by' => $actor->id, 'followed_up_at' => now(),
                ]);
                $this->audit->record($actor, AuditAction::ExpertFollowedUp, ExpertRecommendation::class, $current->id,
                    ['status' => RecommendationStatus::Accepted->value], $current->only(['status', 'follow_up_note']));
            }, config('kidlink.school_year.transaction_attempts'));
    }
}
