<?php

namespace App\Modules\Expert\Policies;

use App\Models\User;

final class ExpertRulePolicy
{
    // Limits the operational rule base to the Super Admin.
    public function manage(User $actor): bool
    {
        return $actor->role === 'super_admin';
    }
}
