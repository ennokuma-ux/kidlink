<?php

namespace App\Support\Navigation;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceCorrection;

final class PendingCorrections implements BadgeResolver
{
    // Counts the pending correction queue for the Super Admin.
    public function count(User $user): int
    {
        return $user->role === 'super_admin' ? AttendanceCorrection::query()->pending()->count() : 0;
    }
}
