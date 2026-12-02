<?php

namespace App\Modules\Enrollment\Policies;

use App\Models\User;
use App\Modules\Enrollment\Models\EnrollmentImport;

class EnrollmentImportPolicy
{
    // Allows the Super Admin to prepare an enrollment file.
    public function create(User $user): bool
    {
        return $user->role === 'super_admin';
    }

    // Allows only the preview owner to read or confirm it before it expires.
    public function view(User $user, EnrollmentImport $batch): bool
    {
        return $this->create($user) && (int) $batch->user_id === (int) $user->id && $batch->expires_at->isFuture();
    }
}
