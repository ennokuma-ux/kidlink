<?php

namespace App\Modules\Profiling;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Enums\GuardianRelationship;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ParentChildLinks
{
    // Finds the parent logins with access through any current relationship to the child.
    public function parentsFor(Student $child): Builder
    {
        return User::query()->where('role', 'parent')->whereExists(
            Student::forGuardianLogin(DB::raw('users.id'))->whereKey($child->id)->selectRaw('1')->toBase()
        );
    }

    // Loads only the linked children of a page of parent accounts and applies an optional staff scope.
    public function loadChildren(Collection $parents, ?Builder $visibleChildren = null): void
    {
        $parents = $parents->where('role', 'parent');
        // Applies the worker's roster to each representation of a parent link.
        $applyScope = fn ($children) => $children->when($visibleChildren !== null,
            fn ($query) => $query->whereIn('students.id', (clone $visibleChildren)->select('students.id')));

        $parents->load([
            'children' => fn ($children) => $applyScope($children)->forGuardianLogin(DB::raw('parent_student.parent_id')),
            'students' => fn ($children) => $applyScope($children)->forGuardianLogin(DB::raw('students.parent_id')),
            'guardianProfile.students' => $applyScope,
        ]);

        foreach ($parents as $parent) {
            $parent->setRelation('children', $parent->children->merge($parent->students)
                ->merge($parent->guardianProfile?->students ?? [])->sortBy('name')->values());
        }
    }

    // Replaces every login link for one child while keeping guardian records and unlink history.
    public function replaceParents(Student $student, array $ids): void
    {
        DB::transaction(
            // Applies replacements atomically, keeping at least one existing guardian.
            function () use ($student, $ids): void {
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            $parents = User::query()->where('role', 'parent')->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $hadGuardian = $child->guardians()->exists();
            $retired = Guardian::withTrashed()->whereNotNull('user_id')->whereNotIn('user_id', $ids)->select('id');
            DB::table('guardian_student')->where('student_id', $child->id)->whereIn('guardian_id', $retired)
                ->whereNull('unlinked_at')->update(['unlinked_at' => now(), 'is_primary' => false, 'updated_at' => now()]);
            $child->parents()->sync($ids);
            $child->update(['parent_id' => $ids[0] ?? null]);

            foreach (array_unique($ids) as $id) {
                $parent = $parents->get($id) ?? throw ValidationException::withMessages(['parent_ids' => __('hardening.parent_account_required')]);
                $this->linkParent($child, $parent);
            }
            if ($hadGuardian && $child->guardians()->doesntExist()) {
                $this->lastGuardian();
            }
            }, config('kidlink.school_year.transaction_attempts'));
    }

    // Replaces one parent's children and removes legacy associations even when the selection is empty.
    public function replaceChildren(User $parent, array $ids): void
    {
        DB::transaction(function () use ($parent, $ids): void {
            $login = User::query()->lockForUpdate()->findOrFail($parent->id);
            $selected = array_fill_keys($ids, true);
            $guardian = Guardian::withTrashed()->where('user_id', $login->id)->first();
            $children = Student::query()->where(fn (Builder $children) => $children->whereKey($ids)
                ->orWhere('students.parent_id', $login->id)
                ->orWhereHas('parents', fn (Builder $parents) => $parents->whereKey($login->id))
                ->orWhereHas('guardianLinks', fn (Builder $links) => $links->withTrashed()->whereKey($guardian?->id)->whereNull('guardian_student.unlinked_at')));

            foreach ($children->lockForUpdate()->lazyById() as $child) {
                if (isset($selected[$child->id])) {
                    $this->linkParent($child, $login);
                } else {
                    $this->unlinkLogin($child, $login->id, $guardian);
                }
            }
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Records a guardian relationship and updates both legacy links for a login-bearing guardian.
    public function linkGuardian(Student $child, Guardian $guardian, array $attributes): void
    {
        if ($attributes['is_primary']) {
            DB::table('guardian_student')->where('student_id', $child->id)->where('guardian_id', '<>', $guardian->id)
                ->whereNull('unlinked_at')->where('is_primary', true)->update(['is_primary' => false, 'updated_at' => now()]);
        }

        $child->guardianLinks()->syncWithoutDetaching([$guardian->id => $attributes + ['unlinked_at' => null]]);
        if ($guardian->user_id !== null) {
            $child->parents()->syncWithoutDetaching([$guardian->user_id]);
            if ($child->parent_id === null || $attributes['is_primary']) {
                $child->update(['parent_id' => $guardian->user_id]);
            }
        }
    }

    // Retires the guardian relationship and clears access through its legacy projections.
    public function unlinkGuardian(Student $child, Guardian $guardian): void
    {
        $this->unlinkLogin($child, $guardian->user_id, $guardian);
    }

    // Preserves a guardian's previous relationship when explicitly reconnecting their login.
    private function linkParent(Student $child, User $parent): void
    {
        $guardian = Guardian::withTrashed()->firstOrCreate(['user_id' => $parent->id], [
            'first_name' => $parent->first_name,
            'last_name' => $parent->last_name,
            'contact' => $parent->contact,
        ]);
        if ($guardian->trashed()) {
            throw ValidationException::withMessages(['parent_ids' => __('profiling.errors.parent_login')]);
        }

        $existing = $child->guardianLinks()->whereKey($guardian->id)->first()?->pivot;
        $this->linkGuardian($child, $guardian, [
            'relationship' => $existing?->relationship ?? GuardianRelationship::Guardian->value,
            'is_primary' => (bool) $existing?->is_primary,
        ]);
    }

    // Explains why staff must add another guardian before removing this one.
    private function lastGuardian(): never
    {
        throw ValidationException::withMessages(['guardian' => __('records.last_guardian')]);
    }

    // Retains the pivot as history and chooses another linked login if the primary was removed.
    private function unlinkLogin(Student $child, ?int $parentId, ?Guardian $guardian): void
    {
        if ($guardian !== null) {
            if ($child->guardians()->whereKey($guardian->id)->exists()
                && $child->guardians()->whereKeyNot($guardian->id)->doesntExist()) {
                $this->lastGuardian();
            }

            DB::table('guardian_student')->where('student_id', $child->id)->where('guardian_id', $guardian->id)
                ->whereNull('unlinked_at')->update(['unlinked_at' => now(), 'is_primary' => false, 'updated_at' => now()]);
        }
        if ($parentId === null) {
            return;
        }

        $child->parents()->detach($parentId);
        if ((int) $child->parent_id === $parentId) {
            $child->update(['parent_id' => null]);
            $child->update(['parent_id' => $this->parentsFor($child)->orderBy('users.id')->value('users.id')]);
        }
    }
}
