<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Profiling\Enums\StudentAccountSort;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class BrowseProfiles
{
    // Uses the same current roster for profiles and guardian choices.
    public function __construct(private ChildAccess $access) {}

    // Searches center profiles or the active children assigned to the given CDW.
    public function children(string $search, ?User $worker = null, array $filters = []): LengthAwarePaginator
    {
        $children = $worker === null ? Student::query() : $this->access->forCdw($worker);
        if ($search !== '') {
            $this->matchName($children, $search);
        }

        if ($worker !== null) {
            $children->where('is_active', true);
            CdwRecordFilters::children($children, $filters);
        }
        if (isset($filters['sex'])) {
            $children->where('students.sex', $filters['sex']);
        }
        if ($filters['needs_guardian'] ?? false) {
            $children->whereNotIn('students.id', Student::query()->withCompleteGuardian()->select('students.id'));
        }

        $sort = StudentAccountSort::tryFrom($filters['sort'] ?? '') ?? StudentAccountSort::NameAscending;
        $sort->apply($children);

        return $children->with('currentEnrollment.section')->orderBy('students.id')
            ->paginate(CdwRecordFilters::pageSize())->withQueryString();
    }

    // Finds unlinked guardian records available to staff for a known child.
    public function guardianChoices(Student $student, User $staff, string $search): LengthAwarePaginator
    {
        return Guardian::query()->whereDoesntHave('students', fn (Builder $children) => $children->whereKey($student->id))
            ->when($staff->role === 'teacher', fn (Builder $guardians) => $guardians
                ->whereNull('guardians.user_id')->whereHas('students', fn (Builder $children) => $children
                    ->whereIn('students.id', $this->access->forCdw($staff)->select('students.id'))))
            ->tap(fn (Builder $guardians) => $this->matchName($guardians, $search))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->paginate(config('kidlink.profiling.page_size'), pageName: 'matches_page')->withQueryString();
    }

    // Searches name parts in SQL as individual words.
    private function matchName(Builder $query, string $search): void
    {
        $parts = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($parts as $part) {
            $query->where(fn (Builder $names) => $names
                ->whereLike('first_name', '%'.$part.'%')->orWhereLike('last_name', '%'.$part.'%'));
        }
    }
}
