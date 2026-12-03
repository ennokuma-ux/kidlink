<?php

namespace App\Modules\Profiling\Actions;

use App\Models\User;
use App\Modules\Enrollment\Actions\EnrollChild;
use App\Modules\Profiling\ParentChildLinks;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateAdminAccount
{
    // Receives the existing child, enrollment, and family writers.
    public function __construct(private SaveChildProfile $profiles, private EnrollChild $enroll, private ParentChildLinks $links, private ManageGuardians $guardians) {}

    // Creates a login and any linked child record, returning generated credentials when needed.
    public function execute(User $actor, array $data): ?array
    {
        $generatedPassword = match ($data['role']) {
            'student', 'parent' => Str::password(config('kidlink.profiling.request_password_length'), symbols: false, spaces: false),
            default => null,
        };

        return DB::transaction(
            // Saves the login, enrollment, and family links together.
            function () use ($actor, $data, $generatedPassword): ?array {
            $teacherId = $data['teacher_id'] ?? null;

            if ($teacherId !== null && ! User::activeChildDevelopmentWorkers()->lockForUpdate()->find($teacherId, ['id'])) {
                throw ValidationException::withMessages(['teacher_id' => __('school_year.errors.active_cdw')]);
            }

            $parents = $this->eligibleParents($data['parent_ids'] ?? []);
            $year = $data['role'] === 'student' ? $this->enroll->requireActive(isset($data['school_year_id']) ? (int) $data['school_year_id'] : null) : null;
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => Hash::make($generatedPassword ?? $data['password']),
                'must_change_password' => $data['role'] === 'parent',
                'role' => $data['role'],
                'contact' => $data['contact'],
                'is_active' => true,
            ]);

            if ($year !== null) {
                $this->createStudent($actor, $user, $year, $data, $teacherId, $parents);
            }

            return $generatedPassword === null ? null : [
                'email' => $user->email,
                'password' => $generatedPassword,
                'role' => $user->role,
            ];
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Checks the submitted parent links in one query and retains their input order.
    private function eligibleParents(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $eligible = User::query()->where('role', 'parent')->where('is_active', true)
            ->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id')->flip();

        foreach ($ids as $index => $id) {
            if (! $eligible->has((int) $id)) {
                throw ValidationException::withMessages(["parent_ids.$index" => __('school_year.child_form.active_parent')]);
            }
        }

        return array_values(array_unique($ids));
    }

    // Creates the profile and enrolls the child using the same placement rules as other intakes.
    private function createStudent(User $actor, User $user, SchoolYear $year, array $data, int|string|null $teacherId, array $parents): void
    {
        $student = $this->profiles->create(Arr::only($data, ['first_name', 'last_name', 'sex', 'date_of_birth', 'dominant_hand']), [
            'teacher_id' => $teacherId, 'user_id' => $user->id,
        ]);
        $this->links->replaceParents($student, $parents);
        $this->guardians->addIntakeGuardians($actor, $student, $data['guardians'] ?? []);
        $this->enroll->execute($actor, $student, Arr::only($data, ['section_id', 'enrolled_on', 'eligibility_reason', 'age_group']), $year->id, $teacherId);
    }
}
