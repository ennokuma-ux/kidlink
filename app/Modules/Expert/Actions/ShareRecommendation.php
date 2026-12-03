<?php

namespace App\Modules\Expert\Actions;

use App\Models\User;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\InterventionShare;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Services\NotificationDelivery;
use App\Modules\Profiling\ParentChildLinks;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ShareRecommendation
{
    // Uses the current guardian links and the Phase 7 notification delivery service.
    public function __construct(private ParentChildLinks $links, private NotificationDelivery $delivery) {}

    // Shares an already accepted recommendation under the same lock used for review.
    public function execute(User $worker, ExpertRecommendation $recommendation): bool
    {
        return DB::transaction(
            // Rechecks the assignment after taking the recommendation lock.
            function () use ($worker, $recommendation): bool {
                $current = ExpertRecommendation::query()->lockForUpdate()->findOrFail($recommendation->id);
                Gate::forUser($worker)->authorize('review', $current);

                return $this->shareAccepted($worker, $current);
            }, config('kidlink.school_year.transaction_attempts'));
    }

    // Sends the family message once while the caller holds the recommendation lock.
    public function shareAccepted(User $worker, ExpertRecommendation $current): bool
    {
        if (! in_array($current->status, [RecommendationStatus::Accepted, RecommendationStatus::FollowedUp], true)) {
            throw ValidationException::withMessages(['share' => __('interventions.accept_first')]);
        }

        if ($current->interventionShare()->exists()) {
            return true;
        }

        $child = $current->student;
        $guardians = $this->links->parentsFor($child)->where('users.is_active', true);
        if (! $child->is_active || ! $guardians->exists()) {
            return false;
        }

        $labels = $current->facts_snapshot['tokens'] ?? [];
        $share = $current->interventionShare()->create([
            'student_id' => $child->id,
            'shared_by' => $worker->id,
            'worker_name' => $worker->first_name,
            'area' => $labels['domain'] ?? $labels['topic'] ?? null,
            'note' => $current->review_note,
        ]);

        $parameters = $share->messageParameters($child->first_name) + ['note' => $share->note];
        $notice = NotificationType::InterventionShared->notice($parameters, 'parent.interventions.index', ['child_id' => $child->id],
            'clipboard', InterventionShare::class, $child->id, (string) $share->id);

        if ($this->delivery->send($notice, $guardians) === 0) {
            $share->delete();

            return false;
        }

        return true;
    }
}
