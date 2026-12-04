<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\GuardianRules;
use App\Modules\Profiling\Models\Guardian;
use App\Modules\Profiling\ParentChildLinks;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageGuardians
{
    // Uses the shared writer for both normalized and legacy parent links.
    public function __construct(private ParentChildLinks $links) {}

    // Adds validated guardians to a new intake in its enclosing transaction.
    public function addIntakeGuardians(User $actor, Student $student, array $guardians, bool $reuseLinks = false): void
    {
        foreach ($guardians as $index => $data) {
            $this->add($student, $data, "guardians.$index.", $reuseLinks, $actor);
        }
    }

    // Finds the optional parent account, reusing its person record if one already exists.
    public function add(Student $student, array $data, string $prefix = '', bool $reuseLinks = false, ?User $actor = null): Guardian
    {
        return DB::transaction(function () use ($student, $data, $prefix, $reuseLinks, $actor): Guardian {
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            if ($actor !== null) {
                Gate::forUser($actor)->authorize('update', $child);
            }

            $profile = $this->profile($data);
            $email = $data['login_email'] ?? null;
            if ($email && $actor?->role !== 'super_admin') {
                $key = User::where('email', $email)->exists() ? 'hardening.guardian_login_admin' : 'profiling.errors.parent_login';
                throw ValidationException::withMessages([$prefix.'login_email' => __($key)]);
            }
            $guardian = $email
                ? $this->forLogin($email, $profile, $prefix)
                : (($reuseLinks ? $this->findLinkedGuardian($child, $data) : null) ?? Guardian::create($profile));

            if ($reuseLinks && $child->guardians()->whereKey($guardian->id)->exists()) {
                return $guardian;
            }

            $this->saveLink($child, $guardian, $data, linkOnly: true, prefix: $prefix);

            return $guardian;
        });
    }

    // Reuses an existing child-specific guardian when another historical year lists the same person.
    private function findLinkedGuardian(Student $student, array $data): ?Guardian
    {
        return $student->guardians()->wherePivot('relationship', $data['relationship'])
            ->whereRaw('lower(guardians.first_name) = ?', [mb_strtolower($data['first_name'])])
            ->whereRaw('lower(guardians.last_name) = ?', [mb_strtolower($data['last_name'])])
            ->where('guardians.middle_name', $data['middle_name'] ?? null)->first();
    }

    // Confirms the submitted optional login before a request or import is saved.
    public function validateLogin(?string $email, string $prefix): void
    {
        if ($email !== null) {
            $this->parentLogin($email, $prefix);
        }
    }

    // Links an existing guardian without replacing that person's details.
    public function link(User $actor, Student $student, Guardian $guardian, array $data): void
    {
        DB::transaction(function () use ($actor, $student, $guardian, $data): void {
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            $person = Guardian::query()->lockForUpdate()->findOrFail($guardian->id);
            Gate::forUser($actor)->authorize('link', [$person, $child]);
            $this->saveLink($child, $person, $data, linkOnly: true);
        });
    }

    // Links a parent login through its existing or newly created guardian profile.
    public function linkAccount(User $actor, Student $student, User $parent, array $data): void
    {
        DB::transaction(function () use ($actor, $student, $parent, $data): void {
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            Gate::forUser($actor)->authorize('linkGuardianAccount', $child);

            $login = User::query()->lockForUpdate()->findOrFail($parent->id);
            $guardian = $this->forLogin($login->email, $login->only(['first_name', 'last_name', 'contact']), '');
            $this->saveLink($child, $guardian, $data, linkOnly: true);
        });
    }

    // Saves the shared person record and the school-specific relationship together.
    public function update(User $actor, Student $student, Guardian $guardian, array $data): void
    {
        DB::transaction(function () use ($actor, $student, $guardian, $data): void {
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            $person = Guardian::query()->lockForUpdate()->findOrFail($guardian->id);
            Gate::forUser($actor)->authorize('update', [$person, $child]);
            $person->update($this->profile($data));
            $this->saveLink($child, $person, $data);
        });
    }

    // Ends this child's association while retaining the guardian and historical link.
    public function unlink(User $actor, Student $student, Guardian $guardian): void
    {
        DB::transaction(function () use ($actor, $student, $guardian): void {
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            $person = Guardian::query()->lockForUpdate()->findOrFail($guardian->id);
            Gate::forUser($actor)->authorize('manageLink', [$person, $child]);
            $this->links->unlinkGuardian($child, $person);
        });
    }

    // Archives the guardian while retaining the underlying person and linkage history.
    public function archive(User $actor, Student $student, Guardian $guardian): void
    {
        DB::transaction(function () use ($actor, $student, $guardian): void {
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            $person = Guardian::query()->lockForUpdate()->findOrFail($guardian->id);
            Gate::forUser($actor)->authorize('update', [$person, $child]);
            if ($person->user_id !== null) {
                $this->links->replaceChildren($person->user, []);
            } else {
                foreach ($person->students()->lockForUpdate()->lazyById(column: 'students.id', alias: 'id') as $linkedChild) {
                    $this->links->unlinkGuardian($linkedChild, $person);
                }
            }
            $person->delete();
        });
    }

    // Updates only the fields that an authenticated parent can edit for their own login.
    public function saveOwnDetails(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data): void {
            $login = User::query()->lockForUpdate()->findOrFail($user->id);
            $guardian = Guardian::withTrashed()->lockForUpdate()->firstOrNew(['user_id' => $login->id], [
                'first_name' => $login->first_name, 'last_name' => $login->last_name, 'contact' => $login->contact,
            ]);

            Gate::forUser($login)->authorize('updateOwn', $guardian);
            $guardian->fill(Arr::only($data, array_keys(GuardianRules::details())))->save();
        });
    }

    // Looks up and locks the matching parent login before creating its person record.
    private function forLogin(string $email, array $profile, string $prefix): Guardian
    {
        $parent = $this->parentLogin($email, $prefix, lock: true);
        $guardian = Guardian::withTrashed()->lockForUpdate()->firstOrNew(['user_id' => $parent->id], $profile);
        if ($guardian->trashed()) {
            throw ValidationException::withMessages([$prefix.'login_email' => __('profiling.errors.parent_login')]);
        }
        if (! $guardian->exists || (blank($guardian->contact) && filled($profile['contact'] ?? null))) {
            $guardian->contact = $profile['contact'] ?? null;
            $guardian->save();
        }

        return $guardian;
    }

    // Looks up an active parent account by its complete email address.
    private function parentLogin(string $email, string $prefix, bool $lock = false): User
    {
        $query = User::query()->where('role', 'parent')->where('is_active', true)->where('email', $email);
        $parent = ($lock ? $query->lockForUpdate() : $query)->first();

        if ($parent === null || Guardian::onlyTrashed()->where('user_id', $parent->id)->exists()) {
            throw ValidationException::withMessages([$prefix.'login_email' => __('profiling.errors.parent_login')]);
        }

        return $parent;
    }

    // Limits guardian profile writes to the validated personal fields.
    private function profile(array $data): array
    {
        return Arr::except($data, ['relationship', 'is_primary', 'login_email']);
    }

    // Records or restores a relationship and keeps one primary guardian per child.
    private function saveLink(Student $student, Guardian $guardian, array $data, bool $linkOnly = false, string $prefix = ''): void
    {
        $existing = $student->guardianLinks()->whereKey($guardian->id)->first();

        if ($linkOnly && $existing !== null && $existing->pivot->unlinked_at === null) {
            throw ValidationException::withMessages([$prefix.'relationship' => __('profiling.errors.guardian_linked')]);
        }

        $this->links->linkGuardian($student, $guardian, [
            'relationship' => $data['relationship'],
            'is_primary' => (bool) ($data['is_primary'] ?? false),
        ]);
    }
}
