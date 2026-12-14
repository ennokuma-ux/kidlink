<?php

namespace App\Support\Navigation;

use App\Models\AccountRequest;
use App\Models\User;
use App\Modules\Profiling\Enums\AccountRequestStatus;

final class PendingAccountRequests implements BadgeResolver
{
    // Counts the pending account requests for the Super Admin.
    public function count(User $user): int
    {
        return $user->role === 'super_admin'
            ? AccountRequest::query()->where('status', AccountRequestStatus::Pending)->count()
            : 0;
    }
}
