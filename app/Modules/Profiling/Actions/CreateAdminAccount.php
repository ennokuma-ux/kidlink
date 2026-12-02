<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Support\AcademicYear;
use App\Support\SectionPlacement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateAdminAccount
{
    // Receives the active year and shared writer used when an account includes a child profile.
    public function __construct(private ActiveSchoolYear $activeSchoolYear, private SaveChildProfile $profiles) {}

    // Creates a login and any linked child record, returning generated credentials when needed.
    public function execute(array $data): ?array
    {
        $generatedPassword = match ($data['role']) {
            'student' => Str::password(10, symbols: false, spaces: false),
            'parent' => empty($data['password']) ? 'password123' : null,
            default => null,
        };

        // Saves the login and profile together so invalid assignments leave no orphan account.
        return DB::transaction(function () use ($data, $generatedPassword): ?array {
            $teacherId = $data['teacher_id'] ?? null;

            if ($teacherId !== null && ! User::activeChildDevelopmentWorkers()->lockForUpdate()->find($teacherId, ['id'])) {
                throw ValidationException::withMessages(['teacher_id' => __('school_year.errors.active_cdw')]);
            }

            $parents = $this->eligibleParents($data['parent_ids'] ?? []);
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => Hash::make($generatedPassword ?? $data['password']),
                'must_change_password' => $data['role'] === 'parent',
                'role' => $data['role'],
                'contact' => $data['contact'] ?? null,
            ]);

            if ($user->role === 'student') {
                $this->createStudent($user, $data, $teacherId, $parents);
            }

            return $generatedPassword === null ? null : [
                'email' => $user->email,
                'password' => $generatedPassword,
                'role' => $user->role,
            ];
        });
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

    // Records the submitted child details and derives placement only when left blank.
    private function createStudent(User $user, array $data, int|string|null $teacherId, array $parents): void
    {
        $student = $this->profiles->create([
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'sex' => $data['sex'],
            'date_of_birth' => $data['date_of_birth'],
            'address' => '',
            'class_name' => ($data['class_name'] ?? null) ?: SectionPlacement::forDateOfBirth($data['date_of_birth']),
            'academic_year' => AcademicYear::store($data['academic_year'] ?? null)
                ?? $this->activeSchoolYear->get()?->label ?? Student::currentAcademicYear(),
            'dominant_hand' => $data['dominant_hand'] ?? 'Not yet established',
            'parent_id' => $parents[0] ?? null,
            'teacher_id' => $teacherId,
            'user_id' => $user->id,
            'enrolled_date' => now(),
            'is_active' => true,
            'father_name' => '',
            'father_contact' => '',
            'mother_name' => '',
            'mother_contact' => '',
            'siblings_count' => 0,
        ]);

        $student->parents()->attach($parents);
    }
}
