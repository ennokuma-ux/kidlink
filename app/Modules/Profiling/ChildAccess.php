<?php

namespace App\Modules\Profiling;

use App\Models\Student;
use App\Models\User;
use App\Modules\SchoolYear\ActiveSchoolYear;
use Illuminate\Database\Eloquent\Builder;

class ChildAccess
{
    // Uses the active school year shared by the staff workflows.
    public function __construct(private ActiveSchoolYear $years) {}

    // Checks whether the worker currently handles the child.
    public function handles(User $worker, Student $child): bool
    {
        return $worker->role === 'teacher' && $this->forCdw($worker)->whereKey($child->id)->exists();
    }

    // Identifies the worker to notify using the same current assignment and legacy fallback.
    public function assignedWorkerId(Student $child): ?int
    {
        $year = $this->years->get();
        $enrollment = $year === null ? null : $child->enrollments()->where('school_year_id', $year->id)->with('section')->first();
        $worker = $enrollment === null ? $child->teacher_id : $enrollment->section?->teacher_id;

        return $worker === null ? null : (int) $worker;
    }

    // Resolves current assignment from enrollment with a fallback for children who lack one.
    public function forCdw(User $worker): Builder
    {
        $year = $this->years->get();
        $children = Student::query();

        if ($year === null) {
            return $children->where('students.teacher_id', $worker->id);
        }

        // Limits the assignment and fallback checks to the same year.
        $currentYear = fn (Builder $enrollments) => $enrollments->where('school_year_id', $year->id);

        return $children->where(fn (Builder $assigned) => $assigned
            ->whereHas('enrollments', fn (Builder $enrollments) => $currentYear($enrollments)
                ->whereHas('section', fn (Builder $section) => $section->where('teacher_id', $worker->id)))
            ->orWhere(fn (Builder $legacy) => $legacy->whereDoesntHave('enrollments', $currentYear)
                ->where('students.teacher_id', $worker->id)));
    }
}
