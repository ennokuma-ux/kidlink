<?php

namespace App\Modules\Profiling\Actions;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Events\AccountIntakeReviewed;
use App\Modules\Enrollment\Actions\EnrollChild;
use App\Modules\Profiling\ChildProfileRules;
use App\Modules\Profiling\Enums\AccountRequestStatus;
use App\Modules\Profiling\Enums\RequestedAccountRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReviewAccountIntake
{
    // Receives the services used to create the approved child and enrollment together.
    public function __construct(
        private SaveChildProfile $profiles,
        private ManageGuardians $guardians,
        private EnrollChild $enroll,
        private CopyLegacyIntake $legacyIntake,
    ) {}

    // Approves a pending request and creates its intake and any login in one transaction.
    public function approve(User $actor, AccountRequest $request): array
    {
        return DB::transaction(function () use ($actor, $request): array {
            $pending = $this->pending($request);
            $isChild = $pending->role === RequestedAccountRole::Child->value;
            if ($isChild && $pending->payload === null) {
                $this->validateLegacyChild($pending);
            }

            [$login, $generatedPassword] = $this->createLogin($pending);
            $student = $isChild ? $this->createChild($actor, $pending, $login) : null;

            $this->decision($actor, $pending, AccountRequestStatus::Approved, null, $student);

            return [$login, $generatedPassword];
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Records a rejection only while the request remains pending.
    public function reject(User $actor, AccountRequest $request, ?string $notes): void
    {
        DB::transaction(fn () => $this->decision($actor, $this->pending($request), AccountRequestStatus::Rejected, $notes));
    }

    // Withdraws a pending request without racing an administrator's decision.
    public function withdraw(AccountRequest $request): void
    {
        DB::transaction(fn () => $this->pending($request)->delete());
    }

    // Locks the request before an approval, rejection, or withdrawal.
    private function pending(AccountRequest $request): AccountRequest
    {
        $locked = AccountRequest::query()->lockForUpdate()->findOrFail($request->id);
        if ($locked->status !== AccountRequestStatus::Pending->value) {
            throw ValidationException::withMessages(['account_request' => __('account_review.already_reviewed')]);
        }

        return $locked;
    }

    // Creates a login only if the approved request includes an email.
    private function createLogin(AccountRequest $request): array
    {
        if (! $request->email) {
            return [null, null];
        }

        if (User::query()->where('email', $request->email)->exists()) {
            throw ValidationException::withMessages(['email' => __('account_review.email_taken')]);
        }

        $parent = $request->role === RequestedAccountRole::Parent->value;
        $generatedPassword = Str::password(config('kidlink.profiling.request_password_length'), symbols: false, spaces: false);
        $login = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'password' => Hash::make($generatedPassword),
            'must_change_password' => $parent,
            'role' => $request->role,
            'contact' => $request->contact,
            'is_active' => true,
        ]);

        return [$login, $generatedPassword];
    }

    // Creates the normalized intake or applies the legacy request fields for older requests.
    private function createChild(User $actor, AccountRequest $request, ?User $login): Student
    {
        $teacherId = $request->teacher_id ?? $request->requested_by;
        $payload = $request->payload;
        if ($payload === null) {
            return $this->legacyChild($request, $login, $teacherId);
        }

        if (! User::query()->activeChildDevelopmentWorkers()->whereKey($teacherId)->exists()) {
            throw ValidationException::withMessages(['teacher_id' => __('school_year.errors.active_cdw')]);
        }

        $student = $this->profiles->create($payload['child'], ['teacher_id' => $teacherId, 'user_id' => $login?->id]);
        $this->guardians->addIntakeGuardians($actor, $student, $payload['guardians']);
        $this->enroll->execute($actor, $student, $payload['enrollment'], (int) $payload['school_year_id'], $teacherId, 'enrollment.');

        return $student;
    }

    // Names any missing legacy child details before creating the account.
    private function validateLegacyChild(AccountRequest $request): void
    {
        $required = array_intersect_key(ChildProfileRules::rules(), array_flip(['first_name', 'last_name', 'sex', 'date_of_birth']));
        Validator::make($request->only(array_keys($required)), $required, [
            'required' => __('hardening.legacy_child_field_required'),
        ], ChildProfileRules::attributes())->validate();
    }

    // Creates the child and copies the records supported by the legacy request.
    private function legacyChild(AccountRequest $request, ?User $login, ?int $teacherId): Student
    {
        $parentIds = User::query()->whereIn('id', $request->parent_ids ?? [])
            ->where('role', 'parent')->where('is_active', true)->orderBy('id')->pluck('id')->all();

        $student = $this->profiles->create($request->only([
            'first_name', 'last_name', 'sex', 'date_of_birth', 'address',
            'class_name', 'dominant_hand', 'father_name', 'father_contact', 'mother_name', 'mother_contact',
        ]) + [
            'academic_year' => $request->academic_year ?: Student::currentAcademicYear(),
            'teacher_id' => $teacherId,
            'user_id' => $login?->id,
            'enrolled_date' => today()->toDateString(),
            'siblings_count' => $request->siblings_count ?? 0,
        ]);
        $this->legacyIntake->forApprovedChild($student, $parentIds);
        $this->enroll->requireGuardian($student);

        return $student;
    }

    // Saves the resolution and the child created during approval when applicable.
    private function decision(User $actor, AccountRequest $request, AccountRequestStatus $status, ?string $notes, ?Student $student = null): void
    {
        $request->update([
            'status' => $status->value,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
            'review_notes' => $notes,
            'student_id' => $student?->id ?? $request->student_id,
        ]);
        AccountIntakeReviewed::dispatch($request, $actor->id);
    }
}
