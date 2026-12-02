<?php

namespace App\Modules\Profiling\Policies;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\ChildAccess;

class ParentAccountPolicy
{
    // Uses the current enrollment assignment for each of a parent's children.
    public function __construct(private ChildAccess $access) {}

    // Restricts parent account status changes to the Super Admin or the family's only CDW.
    public function toggleParentActive(User $actor, User $parent): bool
    {
        if ($parent->role !== 'parent' || ! $actor->is_active) {
            return false;
        }
        if ($actor->role === 'super_admin') {
            return true;
        }
        if ($actor->role !== 'teacher') {
            return false;
        }

        $children = Student::forGuardianLogin($parent->id);
        $assigned = $this->access->forCdw($actor)->select('students.id');

        return $children->exists() && $children->whereNotIn('students.id', $assigned)->doesntExist();
    }
}
