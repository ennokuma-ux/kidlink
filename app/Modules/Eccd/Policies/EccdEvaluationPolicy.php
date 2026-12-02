<?php

namespace App\Modules\Eccd\Policies;

use App\Models\Student;
use App\Models\User;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Profiling\Policies\ChildPolicy;
use App\Modules\SchoolYear\ActiveSchoolYear;

class EccdEvaluationPolicy
{
    // Reuses the child assignment and active school year used by other modules.
    public function __construct(private ChildPolicy $children, private ActiveSchoolYear $years) {}

    // Permits staff who can access the child's profile to see the evaluation.
    public function view(User $user, EccdEvaluation $evaluation): bool
    {
        return $user->is_active && $this->children->view($user, $evaluation->student);
    }

    // Allows the assigned CDW to start an assessment for an active child.
    public function start(User $user, Student $student): bool
    {
        return $user->is_active && $user->role === 'teacher' && $student->is_active && $this->children->view($user, $student);
    }

    // Allows the responsible CDW to edit a draft in the active year.
    public function update(User $user, EccdEvaluation $evaluation): bool
    {
        return $evaluation->status === EvaluationStatus::Draft
            && $this->years->get()?->id === $evaluation->school_year_id
            && $this->start($user, $evaluation->student);
    }

    // Limits score and print pages to finalized assessments visible to staff.
    public function results(User $user, EccdEvaluation $evaluation): bool
    {
        return $evaluation->status === EvaluationStatus::Finalized && $this->view($user, $evaluation);
    }

    // Allows the active Super Admin to browse assessment schedules and referrals.
    public function overview(User $user): bool
    {
        return $user->is_active && $user->role === 'super_admin';
    }

    // Reserves reopening finalized assessments in the active year for the Super Admin.
    public function reopen(User $user, EccdEvaluation $evaluation): bool
    {
        return $this->overview($user) && $evaluation->status === EvaluationStatus::Finalized
            && $this->years->get()?->id === $evaluation->school_year_id;
    }
}
