<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class BrowseProfiles
{
    // Searches the center's profiles in surname order.
    public function children(string $search): LengthAwarePaginator
    {
        return Student::query()->when($search !== '', fn (Builder $children) => $this->matchName($children, $search))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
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
