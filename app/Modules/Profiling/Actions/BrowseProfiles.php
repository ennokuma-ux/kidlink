<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class BrowseProfiles
{
    // Searches center profiles or the active children assigned to the given CDW.
    public function children(string $search, ?User $worker = null): LengthAwarePaginator
    {
        $children = Student::query();
        if ($search !== '') {
            $this->matchName($children, $search);
        }

        if ($worker === null) {
            $children->orderBy('last_name');
        } else {
            $children->where('teacher_id', $worker->id)->where('is_active', true);
        }

        return $children->orderBy('first_name')->orderBy('id')
            ->paginate(config('kidlink.profiling.page_size'))->withQueryString();
    }

    // Finds unlinked guardian records available to staff for a known child.
    public function guardianChoices(Student $student, User $staff, string $search): LengthAwarePaginator
    {
        return Guardian::query()->whereDoesntHave('students', fn (Builder $children) => $children->whereKey($student->id))
            ->when($staff->role === 'teacher', fn (Builder $guardians) => $guardians
                ->whereHas('students', fn (Builder $children) => $children->where('students.teacher_id', $staff->id)))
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
