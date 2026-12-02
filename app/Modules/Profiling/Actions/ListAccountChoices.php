<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\ChildMode\Actions\ListPlayableChildren;
use App\Modules\Profiling\Enums\AccountPickerKind;
use App\Modules\Profiling\ParentChildLinks;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ListAccountChoices
{
    // Reuses the child-mode roster search and the authoritative family links.
    public function __construct(private ListPlayableChildren $children, private ParentChildLinks $links) {}

    // Returns one page of assignable accounts with the labels used by the account form.
    public function search(User $admin, AccountPickerKind $kind, string $search, int $page): LengthAwarePaginator
    {
        if ($kind === AccountPickerKind::Children) {
            return ($this->children)($admin, $search, $page)
                ->through(fn (array $child) => ['id' => $child['id'], 'name' => $child['name']])->withQueryString();
        }

        $accounts = $kind === AccountPickerKind::Cdws
            ? User::activeChildDevelopmentWorkers()
            : User::query()->where('role', 'parent')->where('is_active', true)
                ->whereDoesntHave('guardianProfile', fn ($guardian) => $guardian->onlyTrashed());
        if ($search !== '') {
            $accounts->whereAny([DB::raw("lower(first_name || ' ' || last_name)"), DB::raw('lower(email)')],
                'like', '%'.mb_strtolower($search).'%');
        }

        return $accounts->orderBy('first_name')->orderBy('last_name')->orderBy('id')
            ->paginate(config('kidlink.profiling.account_picker_page_size'), ['id', 'first_name', 'last_name', 'email'], page: $page)
            ->through($this->option(...))->withQueryString();
    }

    // Lists the current account's selections, including archived selections already linked to it.
    public function selections(User $account): array
    {
        $child = $account->role === 'student' ? Student::query()->where('user_id', $account->id)->first() : null;
        $choices = match (true) {
            $child !== null => $this->links->parentsFor($child)->orderBy('id')
                ->get(['id', 'first_name', 'last_name', 'email'])->map($this->option(...)),
            $account->role === 'parent' => Student::forGuardianLogin($account->id)->orderBy('id')
                ->get(['id', 'full_name', 'first_name', 'last_name'])->map(
                    fn (Student $child) => ['id' => $child->id, 'name' => $child->name]
                ),
            default => [],
        };

        return ['choices' => $choices, 'hand' => $child?->dominant_hand, 'enrollments_url' => $child ? route('children.enrollments.index', $child) : null];
    }

    // Formats a parent or CDW as an account picker option.
    public function option(User $account): array
    {
        return ['id' => $account->id, 'name' => $account->full_name, 'email' => $account->email];
    }
}
