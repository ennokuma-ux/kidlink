<?php

namespace App\Modules\ChildMode\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Actions\SearchChildAccounts;
use App\Modules\Profiling\ChildAccess;
use Illuminate\Pagination\LengthAwarePaginator;

class ListPlayableChildren
{
    // Reuses the child profile's assignment rules and the shared picker query.
    public function __construct(private ChildAccess $access, private SearchChildAccounts $search) {}

    // Finds and paginates active children the signed-in adult may play as.
    public function __invoke(User $user, string $search, int $page): LengthAwarePaginator
    {
        $students = match ($user->role) {
            'teacher' => $this->access->forCdw($user),
            'parent' => Student::forGuardianLogin($user->id),
            default => Student::query()->whereRaw('1 = 0'),
        };

        return $this->search->page($students, $search, $page, config('kidlink.ui.child_picker_page_size'))
            ->through(fn (Student $student) => $this->pickerAccount($student));
    }

    // Provides the visible label and the existing Child Mode action for a child.
    private function pickerAccount(Student $student): array
    {
        return [
            'id' => $student->id,
            'first' => $student->first_name,
            'name' => $student->name,
            'class_name' => $student->class_name ? Student::sectionLabel($student->class_name) : null,
            'initial' => mb_strtoupper(mb_substr($student->first_name ?: '?', 0, 1)),
            'url' => route('child-mode.enter', $student),
            'photo_url' => route('children.photo', $student),
            'photo_alt' => __('profiling.avatar_alt', ['name' => $student->name]),
        ];
    }
}
