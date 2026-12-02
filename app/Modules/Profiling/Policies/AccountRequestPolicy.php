<?php

namespace App\Modules\Profiling\Policies;

use App\Models\AccountRequest;
use App\Models\User;

class AccountRequestPolicy
{
    // Allows a Child Development Worker to request new child or parent accounts.
    public function create(User $user): bool
    {
        return $user->role === 'teacher';
    }

    // Restricts the original request and its payload to the worker who submitted it.
    public function viewOwn(User $user, AccountRequest $request): bool
    {
        return $this->create($user) && (int) $request->requested_by === (int) $user->id;
    }

    // Allows only the Super Admin to review requests.
    public function review(User $user): bool
    {
        return $user->role === 'super_admin';
    }
}
