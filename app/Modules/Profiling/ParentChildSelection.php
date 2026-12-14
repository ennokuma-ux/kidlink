<?php

namespace App\Modules\Profiling;

use App\Models\Student;
use App\Modules\Profiling\Actions\SearchChildAccounts;
use Illuminate\Http\Request;

class ParentChildSelection
{
    // Reuses the paginated child-account search within a parent's scope.
    public function __construct(private SearchChildAccounts $search) {}

    // Pages the parent's active children and resolves the selection against the same scope.
    public function forRequest(Request $request): array
    {
        $available = Student::forGuardianLogin($request->user()->id)->where('students.is_active', true);
        $selected = $request->integer('child_id');
        $child = ($selected ? (clone $available)->find($selected) : null) ?? (clone $available)->orderBy('id')->first();
        $query = $request->query('child_search');
        $childSearch = is_string($query) ? trim($query) : '';
        $children = $this->search->page($available, $childSearch, max(1, $request->integer('children_page')), config('kidlink.profiling.page_size'))
            ->setPageName('children_page')->withQueryString();

        return compact('child', 'children', 'childSearch');
    }
}
