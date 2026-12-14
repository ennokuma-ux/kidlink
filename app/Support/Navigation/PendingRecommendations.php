<?php

namespace App\Support\Navigation;

use App\Models\User;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Services\RecommendationQueries;

final class PendingRecommendations implements BadgeResolver
{
    // Uses the same child scope as the CDW recommendation queue.
    public function __construct(private RecommendationQueries $recommendations) {}

    // Counts individual pending recommendations visible to the CDW.
    public function count(User $user): int
    {
        return $user->role === 'teacher'
            ? $this->recommendations->visible($user)->reorder()->where('status', RecommendationStatus::Pending)->count()
            : 0;
    }
}
