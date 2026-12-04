<?php

namespace App\Modules\Profiling\Policies;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\ChildAccess;

class ChildPolicy
{
    // Shares the current child assignment rules with the other staff workflows.
    public function __construct(private ChildAccess $access) {}

    // Limits center-wide child browsing to the Super Admin.
    public function viewAny(User $user): bool
    {
        return $user->role === 'super_admin';
    }

    // Allows the Super Admin and the child's assigned worker to open the staff profile.
    public function view(User $user, Student $student): bool
    {
        return $user->role === 'super_admin'
            || $this->access->handles($user, $student);
    }

    // Allows the responsible staff to maintain the child's profile.
    public function update(User $user, Student $student): bool
    {
        return $this->view($user, $student);
    }

    // Reserves linking a parent account to a child for the Super Admin.
    public function linkGuardianAccount(User $user, Student $student): bool
    {
        return $user->role === 'super_admin' && $this->update($user, $student);
    }

    // Permits only the child's linked parent logins to open the parent profile.
    public function viewAsParent(User $user, Student $student): bool
    {
        return $user->role === 'parent'
            && Student::forGuardianLogin($user->id)->whereKey($student->id)->exists();
    }

    // Permits a child's photo only to responsible staff, linked parents, and the child.
    public function viewPhoto(User $user, Student $student): bool
    {
        return $user->is_active && match ($user->role) {
            'student' => (int) $student->user_id === (int) $user->id && ! Student::loginIsShared($user->id)
                && $this->mayViewDuringChildMode($student),
            'parent' => $this->viewAsParent($user, $student),
            default => $this->view($user, $student),
        };
    }

    // Rechecks the initiating adult's access while their Child Mode session is open.
    private function mayViewDuringChildMode(Student $student): bool
    {
        if (! filter_var(session('student_mode'), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        if ((int) session('student_child_id') !== (int) $student->id) {
            return false;
        }

        $adult = User::find(session('parent_user_id'));

        return $adult !== null && $adult->is_active
            && ($this->view($adult, $student) || $this->viewAsParent($adult, $student));
    }
}
