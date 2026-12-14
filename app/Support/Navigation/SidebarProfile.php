<?php

namespace App\Support\Navigation;

use App\Models\Student;
use App\Models\User;
use App\Modules\SchoolYear\Models\SchoolYear;

final class SidebarProfile
{
    // Shows the first active section or linked child for the current account.
    public function subtitle(User $user, ?SchoolYear $year): string
    {
        return match ($user->role) {
            'super_admin' => __('sidebar.super_admin'),
            'admin' => __('sidebar.admin'),
            'teacher' => $year?->sections()->where('teacher_id', $user->id)->oldest('id')->value('name') ?? __('sidebar.teacher'),
            'parent' => $this->parentSubtitle($user),
            default => __('sidebar.student'),
        };
    }

    // Looks up one child in the existing guardian scope for the parent card.
    private function parentSubtitle(User $user): string
    {
        $child = Student::forGuardianLogin($user->id)->where('students.is_active', true)->oldest('students.id')
            ->first(['students.first_name', 'students.last_name']);

        return $child === null ? __('admin_ui.parent') : __('sidebar.parent_child', ['child' => $child->name]);
    }
}
