<?php

namespace App\Modules\SchoolYear\Policies;

use App\Models\User;

class SchoolYearPolicy
{
    // Gives the Super Admin access to school years, sections and calendar exceptions.
    public function manage(User $user): bool
    {
        return $user->role === 'super_admin';
    }
}
