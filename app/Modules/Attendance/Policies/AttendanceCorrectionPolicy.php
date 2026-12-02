<?php

namespace App\Modules\Attendance\Policies;

use App\Models\User;

class AttendanceCorrectionPolicy
{
    // Limits the corrections queue to the active Super Admin role.
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->role === 'super_admin';
    }

    // Restricts approval and rejection to the same role as the queue.
    public function review(User $user): bool
    {
        return $this->viewAny($user);
    }
}
