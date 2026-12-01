<?php

namespace App\Modules\ChildMode\Actions;

use App\Models\Student;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ListPlayableChildren
{
    // Finds and paginates active children the signed-in adult may play as.
    public function __invoke(User $user, string $search, int $page): LengthAwarePaginator
    {
        $students = match ($user->role) {
            'teacher' => $user->teacherStudents(),
            'parent' => $user->children(),
            'super_admin', 'admin' => Student::query(),
            default => Student::query()->whereRaw('1 = 0'),
        };

        if ($search !== '') {
            $students->whereAny([
                DB::raw('lower(students.full_name)'),
                DB::raw('lower(students.first_name)'),
                DB::raw('lower(students.last_name)'),
                DB::raw('lower(students.class_name)'),
            ], 'like', '%'.mb_strtolower($search).'%');
        }

        return $students->whereRaw('students.is_active = true')
            ->orderBy('students.first_name')
            ->orderBy('students.id')
            ->paginate(config('kidlink.ui.child_picker_page_size'), [
                'students.id', 'students.first_name', 'students.last_name', 'students.full_name', 'students.class_name',
            ], page: $page)
            ->through($this->pickerAccount(...));
    }

    // Provides the visible label and the existing Child Mode action for a child.
    private function pickerAccount(Student $student): array
    {
        return [
            'id' => $student->id,
            'first' => $student->first_name,
            'name' => $student->name,
            'class_name' => $student->class_name,
            'initial' => mb_strtoupper(mb_substr($student->first_name ?: '?', 0, 1)),
            'url' => route('child-mode.enter', $student),
        ];
    }
}
