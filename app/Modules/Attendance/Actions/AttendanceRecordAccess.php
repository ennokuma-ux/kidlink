<?php

namespace App\Modules\Attendance\Actions;

use App\Models\Attendance;
use App\Models\User;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Database\Eloquent\Builder;

class AttendanceRecordAccess
{
    // Receives the lookup for a child's dated enrollment placement.
    public function __construct(private EnrollmentPlacement $placement) {}

    // Finds pre-sheet records owned by the worker through dated placement or legacy assignment.
    public function legacyFor(User $worker): Builder
    {
        $placement = $this->placement->sectionAtDate('attendance.student_id', 'attendance.date');
        $assigned = Section::query()->select('teacher_id')->where('sections.id', '=', $placement);

        return Attendance::query()->whereNull('attendance_sheet_id')->where(
            fn (Builder $records) => $records->where($assigned, '=', $worker->id)
                ->orWhere(fn (Builder $fallback) => $fallback->where($placement, '=', null)
                    ->whereHas('student', fn (Builder $student) => $student->where('teacher_id', $worker->id)))
        );
    }

    // Includes locked sheet records and legacy records with a dated placement in the report section.
    public function forSection(Section $section): Builder
    {
        $placement = $this->placement->sectionAtDate('attendance.student_id', 'attendance.date');

        return Attendance::query()->where(
            fn (Builder $records) => $records
                ->whereHas('sheet', fn (Builder $sheet) => $sheet->where('section_id', $section->id)->submitted())
                ->orWhere(fn (Builder $legacy) => $legacy->whereNull('attendance_sheet_id')->where($placement, '=', $section->id))
        );
    }

    // Includes pre-sheet marks for children without a section on the recorded day.
    public function unplaced(): Builder
    {
        $section = $this->placement->sectionAtDate('attendance.student_id', 'attendance.date');

        return Attendance::query()->whereNull('attendance_sheet_id')->where($section, '=', null);
    }

    // Matches the child's full name or the first and last name from the profile.
    public function matchingChild(Builder $students, string $search): Builder
    {
        $pattern = '%'.$search.'%';

        return $students->where(fn (Builder $names) => $names
            ->whereLike('full_name', $pattern)
            ->orWhereRaw("LOWER(first_name || ' ' || last_name) LIKE LOWER(?)", [$pattern]));
    }
}
