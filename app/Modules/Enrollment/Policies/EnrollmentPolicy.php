<?php

namespace App\Modules\Enrollment\Policies;

use App\Models\Student;
use App\Models\User;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\ActiveSchoolYear;

class EnrollmentPolicy
{
    // Allows the Super Admin to browse the center's enrollment lists and historical imports.
    public function viewAny(User $user): bool
    {
        return $user->role === 'super_admin';
    }

    // Allows staff responsible for the child to submit an active-year intake.
    public function create(User $user, Student $student): bool
    {
        return $user->can('update', $student);
    }

    // Allows staff with access to the child to see the intake record.
    public function view(User $user, Enrollment $enrollment, Student $student): bool
    {
        return (int) $enrollment->student_id === (int) $student->id && $user->can('view', $student);
    }

    // Allows the assigned worker to edit current enrollment and the Super Admin to correct history.
    public function update(User $user, Enrollment $enrollment, Student $student): bool
    {
        return $this->view($user, $enrollment, $student)
            && ($user->role === 'super_admin' || (int) app(ActiveSchoolYear::class)->get()?->id === (int) $enrollment->school_year_id);
    }
}
