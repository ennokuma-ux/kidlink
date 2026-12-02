<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;

class ListEligibleCdws
{
    // Finds active CDWs by name or email and returns one page of picker options.
    public function execute(string $search): Paginator
    {
        $query = User::activeChildDevelopmentWorkers();

        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $query->whereAny([
                DB::raw("lower(first_name || ' ' || last_name)"),
                DB::raw('lower(email)'),
            ], 'like', $term);
        }

        return $query->orderBy('first_name')->orderBy('last_name')->orderBy('id')
            ->simplePaginate(config('kidlink.school_year.cdw_page_size'), ['id', 'first_name', 'last_name', 'email'])
            ->withQueryString()
            ->through($this->option(...));
    }

    // Formats the identifier and label needed by the picker.
    private function option(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->full_name, 'email' => $user->email];
    }
}
