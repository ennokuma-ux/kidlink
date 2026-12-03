<?php

namespace App\Modules\Profiling\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SearchChildAccounts
{
    // Filters and paginates active children within the caller's authorized roster.
    public function page(Builder $students, string $search, int $page, int $size, array $columns = ['students.id', 'students.first_name', 'students.last_name', 'students.full_name', 'students.class_name']): LengthAwarePaginator
    {
        if ($search !== '') {
            $students->whereAny([
                DB::raw('lower(students.full_name)'),
                DB::raw('lower(students.first_name)'),
                DB::raw('lower(students.last_name)'),
                DB::raw('lower(students.class_name)'),
            ], 'like', '%'.mb_strtolower($search).'%');
        }

        return $students->where('students.is_active', true)
            ->orderBy('students.first_name')
            ->orderBy('students.id')
            ->paginate($size, $columns, page: $page);
    }
}
