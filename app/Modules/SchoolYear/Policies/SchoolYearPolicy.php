<?php

namespace App\Modules\SchoolYear\Policies;

use App\Models\User;
use App\Modules\SchoolYear\Models\Section;

class SchoolYearPolicy
{
    // Gives the Super Admin access to school years, sections and calendar exceptions.
    public function manage(User $user): bool
    {
        return $user->role === 'super_admin';
    }

    // Allows a CDW to set audio for an assigned section and the Super Admin to manage all sections.
    public function manageSectionAudio(User $user, Section $section): bool
    {
        return $user->is_active && ($this->manage($user)
            || ($user->role === 'teacher' && (int) $user->id === $section->teacher_id));
    }
}
