<?php

namespace App\Modules\Attendance\Policies;

use App\Models\Attendance;
use App\Models\User;
use App\Modules\Attendance\Actions\AttendanceRecordAccess;
use App\Modules\Attendance\Enums\SheetStatus;
use Illuminate\Auth\Access\Response;

class AttendancePolicy
{
    // Receives the lookup for legacy entries without a sheet.
    public function __construct(private AttendanceRecordAccess $records) {}

    // Allows the responsible worker to see and request corrections to a published record.
    public function requestCorrection(User $user, Attendance $attendance): Response
    {
        $allowed = $user->is_active && $user->role === 'teacher'
            && ($attendance->attendance_sheet_id === null
                ? $this->records->legacyFor($user)->whereKey($attendance->id)->exists()
                : $attendance->sheet->status === SheetStatus::Submitted && $attendance->sheet->section->teacher_id === $user->id);

        return $allowed ? Response::allow() : Response::deny(__('attendance.errors.assignment'));
    }
}
