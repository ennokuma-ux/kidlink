<?php

namespace App\Modules\Profiling\Policies;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Database\Eloquent\Builder;

class GuardianPolicy
{
    // Allows a parent to manage the profile attached to their own login.
    public function updateOwn(User $user, Guardian $guardian): bool
    {
        return $user->role === 'parent' && (int) $guardian->user_id === (int) $user->id
            && ! $guardian->trashed();
    }

    // Allows caregivers already known to this worker to be linked to another assigned child.
    public function link(User $user, Guardian $guardian, Student $student): bool
    {
        return $user->can('update', $student)
            && ($user->role === 'super_admin' || $guardian->students()->where('students.teacher_id', $user->id)->exists());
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
        return $this->manageLink($user, $guardian, $student)
            && ($user->role === 'super_admin' || ! ($guardian->has_other_workers ?? $guardian->students()->where(
                fn (Builder $children) => $children->where('students.teacher_id', '<>', $user->id)
                    ->orWhereNull('students.teacher_id')
            )->exists()));
    }
}
