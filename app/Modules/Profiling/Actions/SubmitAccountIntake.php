<?php

namespace App\Modules\Profiling\Actions;

use App\Models\AccountRequest;
use App\Models\User;
use App\Modules\Enrollment\Actions\EnrollChild;
use App\Modules\Profiling\Enums\AccountRequestStatus;
use App\Modules\Profiling\Enums\RequestedAccountRole;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SubmitAccountIntake
{
    // Receives the services that check a proposed intake before it reaches approval.
    public function __construct(private EnrollChild $enroll, private ManageGuardians $guardians) {}

    // Stages a child intake or a parent login request for the Super Admin.
    public function execute(User $worker, array $data): AccountRequest
    {
        $attributes = [
            'requested_by' => $worker->id,
            'teacher_id' => $worker->id,
            'role' => $data['role'],
            'status' => AccountRequestStatus::Pending->value,
        ];

        if ($data['role'] === RequestedAccountRole::Child->value) {
            return AccountRequest::create($attributes + $this->childIntake($worker, $data));
        }

        if (AccountRequest::query()->where('status', AccountRequestStatus::Pending->value)->where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => __('teacher.request_email_pending')]);
        }

        return AccountRequest::create($attributes + [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => isset($data['password']) ? Hash::make($data['password']) : null,
            'contact' => $data['contact'] ?? null,
        ]);
    }

    // Validates and packages the new child's intake for later approval into the same year.
    private function childIntake(User $worker, array $data): array
    {
        $year = $this->enroll->requireActive(isset($data['school_year_id']) ? (int) $data['school_year_id'] : null);
        $child = $data['child'];
        $plan = $this->enroll->prepare($year, $child['date_of_birth'], $data['enrollment'], $worker->id, 'enrollment.');
        foreach ($data['guardians'] as $index => $guardian) {
            $this->guardians->validateLogin($guardian['login_email'] ?? null, "guardians.$index.");
        }

        return [
            'first_name' => $child['first_name'],
            'last_name' => $child['last_name'],
            'payload' => [
                'school_year_id' => $year->id,
                'school_year_label' => $year->label,
                'placement' => [
                    'section' => $plan['section_id'] === null ? null : $year->sections()->whereKey($plan['section_id'])->value('name'),
                    'session' => $plan['session'],
                    'age_months_at_start' => $plan['age_months_at_start'],
                    'eligibility' => $plan['eligibility']->value,
                ],
                'child' => $child,
                'guardians' => $data['guardians'],
                'enrollment' => $data['enrollment'],
            ],
        ];
    }
}
