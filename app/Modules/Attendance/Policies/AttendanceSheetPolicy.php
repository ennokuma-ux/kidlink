<?php

namespace App\Modules\Attendance\Policies;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Auth\Access\Response;

class AttendanceSheetPolicy
{
    // Allows active Child Development Workers to browse their attendance.
    public function browse(User $user): bool
    {
        return $user->is_active && $user->role === 'teacher';
    }

    // Limits section recording to its assigned Child Development Worker.
    public function record(User $user, Section $section): Response
    {
        return $this->browse($user) && $section->teacher_id === $user->id
            ? Response::allow()
            : Response::deny(__('attendance.errors.assignment'));
    }

    // Limits a sheet to the worker assigned to its section.
    public function view(User $user, AttendanceSheet $sheet): Response
    {
        return $this->record($user, $sheet->section);
    }

    // Allows the active Super Admin to print attendance reports.
    public function report(User $user): bool
    {
        return $user->is_active && $user->role === 'super_admin';
    }
}
