<?php

namespace App\Modules\Expert\Policies;

use App\Models\User;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Profiling\ChildAccess;

final class ExpertRecommendationPolicy
{
    // Uses current child assignment for review and restricted viewing.
    public function __construct(private ChildAccess $access) {}

    // Allows CDWs and the Super Admin to open their recommendation browser.
    public function viewAny(User $actor): bool
    {
        return in_array($actor->role, ['teacher', 'super_admin'], true);
    }

    // Allows the Super Admin or the assigned CDW to see one recommendation.
    public function view(User $actor, ExpertRecommendation $recommendation): bool
    {
        return $actor->role === 'super_admin' || $this->review($actor, $recommendation);
    }

    // Limits decisions to the CDW currently responsible for the child.
    public function review(User $actor, ExpertRecommendation $recommendation): bool
    {
        return $actor->role === 'teacher' && $this->access->handles($actor, $recommendation->student);
    }
}
