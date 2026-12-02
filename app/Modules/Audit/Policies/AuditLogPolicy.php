<?php

namespace App\Modules\Audit\Policies;

use App\Models\User;

class AuditLogPolicy
{
    // Allows only the Super Admin to read the audit history.
    public function viewAny(User $user): bool
    {
        return $user->role === 'super_admin';
    }
}
