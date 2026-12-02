<?php

namespace App\Modules\Profiling\Actions;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\Enums\AccountsTab;
use App\Modules\Profiling\Enums\AccountRequestStatus;
use App\Modules\Profiling\Enums\StudentAccountSort;
use App\Modules\Profiling\ParentChildLinks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ListCdwAccounts
{
    // Reuses the current child roster and the authoritative family links.
    public function __construct(private ChildAccess $access, private ParentChildLinks $links) {}

    // Pages each account list and filters the selected tab before reading its rows.
    public function execute(User $teacher, AccountsTab $tab, array $filters): array
    {
        $students = $this->access->forCdw($teacher);
        $assigned = (clone $students)->select('students.id');
        $family = Student::forGuardianLogin(DB::raw('users.id'))->selectRaw('1');
        $parents = User::query()->where('role', 'parent')
            ->whereExists((clone $family)->whereIn('students.id', clone $assigned)->toBase())
            ->addSelect(['has_other_children' => (clone $family)->whereNotIn('students.id', clone $assigned)->limit(1)]);
        $requests = AccountRequest::query()->where('requested_by', $teacher->id);
        $search = $filters['q'] ?? '';
        $size = config('kidlink.profiling.page_size');

        $sections = (clone $students)->whereNotNull('class_name')->distinct()->orderBy('class_name')->pluck('class_name');
        $activeStudents = $this->studentFilters((clone $students)->where('is_active', true),
            $tab === AccountsTab::Students ? $filters : []);
        $archivedStudents = $this->studentFilters((clone $students)->where('is_active', false),
            $tab === AccountsTab::Archived ? ['q' => $search] : []);

        $requestCounts = (clone $requests)->toBase()->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');
        $requests->when($tab === AccountsTab::Requests && $search !== '', fn (Builder $query) => $this->matchPerson($query, $search));

        return [
            'students' => $this->studentPage($activeStudents, AccountsTab::Students, 'students_page'),
            'archivedStudents' => $this->studentPage($archivedStudents, AccountsTab::Archived, 'archived_students_page'),
            'activeParents' => $this->parentPage((clone $parents)->where('is_active', true), $students, AccountsTab::Parents,
                $tab === AccountsTab::Parents ? $search : '', 'parents_page'),
            'archivedParents' => $this->parentPage((clone $parents)->where('is_active', false), $students, AccountsTab::Archived,
                $tab === AccountsTab::Archived ? $search : '', 'archived_parents_page'),
            'accountRequests' => $requests->with(['reviewer', 'student'])->latest()->orderByDesc('id')
                ->paginate($size, pageName: 'requests_page')->withQueryString()->appends(['view' => AccountsTab::Requests->value]),
            'requestCounts' => $requestCounts->all() + array_fill_keys(array_column(AccountRequestStatus::cases(), 'value'), 0),
            'sections' => $sections,
        ];
    }

    // Applies the active child filters using stored values and birth date bounds.
    private function studentFilters(Builder $query, array $filters): Builder
    {
        foreach (['section' => 'class_name', 'year' => 'academic_year', 'hand' => 'dominant_hand'] as $key => $column) {
            if (isset($filters[$key])) {
                $query->where($column, $filters[$key] === '__none' ? null : $filters[$key]);
            }
        }

        if (isset($filters['age'])) {
            $age = (int) $filters['age'];
            $asOf = today();
            $oldest = $asOf->copy()->subYearsNoOverflow($age + 1)->addDay()->toDateString();
            $youngest = $asOf->copy()->subYearsNoOverflow($age)->addDay()->toDateString();
            $query->where('date_of_birth', '>=', $oldest)->where('date_of_birth', '<', $youngest);
        }

        if (isset($filters['parent'])) {
            $query->where(function (Builder $children) use ($filters): void {
                if ((bool) $filters['parent']) {
                    $children->whereNotNull('parent_id')->orWhereHas('parents')->orWhereHas('guardians', fn (Builder $adults) => $adults->whereNotNull('user_id'));
                } else {
                    $children->whereNull('parent_id')->whereDoesntHave('parents')->whereDoesntHave('guardians', fn (Builder $adults) => $adults->whereNotNull('user_id'));
                }
            });
        }

        $search = $filters['q'] ?? '';
        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $columns = array_map(fn (string $field) => DB::raw("lower($field)"),
                ['first_name', 'last_name', 'full_name', 'class_name', 'academic_year', 'dominant_hand']);
            $query->where(fn (Builder $children) => $children
                ->whereAny($columns, 'like', $term)
                ->orWhereRaw("lower(first_name || ' ' || last_name) like ?", [$term])
                ->orWhereHas('parents', fn (Builder $adults) => $this->matchPerson($adults, $search))
                ->orWhereHas('guardians', fn (Builder $adults) => $this->matchPerson($adults, $search, email: false)));
        }

        $sort = StudentAccountSort::tryFrom($filters['sort'] ?? '') ?? StudentAccountSort::Newest;

        return match ($sort) {
            StudentAccountSort::Name => $query->orderBy('students.first_name')->orderBy('students.last_name'),
            StudentAccountSort::Youngest => $query->orderByDesc('date_of_birth'),
            StudentAccountSort::Oldest => $query->orderBy('date_of_birth'),
            StudentAccountSort::RecentlyEnrolled => $query->orderByRaw('enrolled_date DESC NULLS LAST'),
            StudentAccountSort::Newest => $query->orderByRaw('created_at DESC NULLS LAST'),
        };
    }

    // Pages child accounts with their legacy and normalized guardian names loaded.
    private function studentPage(Builder $query, AccountsTab $tab, string $page): LengthAwarePaginator
    {
        return $query->with(['parents', 'guardians'])->orderByDesc('students.id')
            ->paginate(config('kidlink.profiling.page_size'), pageName: $page)->withQueryString()->appends(['view' => $tab->value]);
    }

    // Pages parent accounts and loads children on the worker's roster.
    private function parentPage(Builder $query, Builder $students, AccountsTab $tab, string $search, string $page): LengthAwarePaginator
    {
        $parents = $query->when($search !== '', fn (Builder $parents) => $this->matchPerson($parents, $search))
            ->orderBy('first_name')->orderBy('last_name')->orderBy('id')
            ->paginate(config('kidlink.profiling.page_size'), pageName: $page)->withQueryString()->appends(['view' => $tab->value]);

        $this->links->loadChildren($parents->getCollection(), $students);

        return $parents;
    }

    // Searches a name and, for login-bearing records, an email address in SQL.
    private function matchPerson(Builder $query, string $search, bool $email = true): Builder
    {
        $columns = array_map(fn (string $field) => DB::raw("lower($field)"),
            $email ? ['first_name', 'last_name', 'email'] : ['first_name', 'last_name']);
        $term = '%'.mb_strtolower($search).'%';

        return $query->where(fn (Builder $person) => $person->whereAny($columns, 'like', $term)
            ->orWhereRaw("lower(first_name || ' ' || last_name) like ?", [$term]));
    }
}
