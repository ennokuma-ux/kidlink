<?php

namespace App\Modules\Profiling\Policies;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\Models\Guardian;

class GuardianPolicy
{
    // Shares the enrollment-based assignment lookup with the child policy.
    public function __construct(private ChildAccess $access) {}

    // Allows a parent to manage the profile attached to their own login.
    public function updateOwn(User $user, Guardian $guardian): bool
    {
        return $user->role === 'parent' && (int) $guardian->user_id === (int) $user->id
            && ! $guardian->trashed();
    }

    // Allows a CDW to link an existing guardian without a login from their own roster.
    public function link(User $user, Guardian $guardian, Student $student): bool
    {
        return $user->can('update', $student)
            && ($user->role === 'super_admin' || ($guardian->user_id === null
                && $guardian->students()->whereIn('students.id', $this->access->forCdw($user)->select('students.id'))->exists()));
    }

    // Allows the worker or administrator to manage an active relationship to this child.
    public function manageLink(User $user, Guardian $guardian, Student $student): bool
    {
        return $user->can('update', $student) && (
            $guardian->relationLoaded('pivot')
                ? (int) $guardian->pivot->student_id === (int) $student->id && $guardian->pivot->unlinked_at === null
                : $student->guardians()->whereKey($guardian->id)->exists()
        );
    }

    // Protects shared guardian details when a worker services only some of their children.
    public function update(User $user, Guardian $guardian, Student $student): bool
    {
        if (! $this->manageLink($user, $guardian, $student)) {
            return false;
        }
        if ($user->role === 'super_admin') {
            return true;
        }

        $children = $guardian->user_id === null ? $guardian->students() : Student::forGuardianLogin($guardian->user_id);
        $outside = $guardian->user_id === null ? $guardian->has_other_guardian_children : $guardian->has_other_workers;

        return ! ($outside ?? $children
            ->whereNotIn('students.id', $this->access->forCdw($user)->select('students.id'))->exists());
    }
}
