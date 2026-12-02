<?php

namespace App\Modules\SchoolYear\Policies;

use App\Models\User;

class CenterSettingPolicy
{
    // Gives the Super Admin access to center settings.
    public function manage(User $user): bool
    {
        return $user->role === 'super_admin';
    }
}
