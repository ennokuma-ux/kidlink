<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Profiling\Enums\GuardianChoiceKind;
use App\Modules\Profiling\Enums\StudentAccountSort;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BrowseProfiles
{
    // Uses the same current roster for profiles and guardian choices.
    public function __construct(private ChildAccess $access) {}

    // Searches center profiles or the active children assigned to the given CDW.
    public function children(string $search, ?User $worker = null, array $filters = []): LengthAwarePaginator
    {
        return $this->matchingChildren($search, $worker, $filters)->with('currentEnrollment.section')->orderBy('students.id')
            ->paginate(CdwRecordFilters::pageSize())->withQueryString();
    }

    // Loads one page of profiles and the matching counts for the section chips.
    public function directory(string $search, array $filters): array
    {
        $children = $this->matchingChildren($search, null, $filters);
        $base = $this->matchingChildren($search, null, array_diff_key($filters, ['section' => true]))->reorder();
        $sections = CdwRecordFilters::activeSections();
        $counts = $base->getQuery()->newQuery()->fromSub($base->select('students.id')->toBase(), 'matches')
            ->join('enrollments', 'enrollments.student_id', '=', 'matches.id')
            ->whereIn('enrollments.section_id', $sections->pluck('id'))
            ->selectRaw('enrollments.section_id, COUNT(DISTINCT matches.id) AS total')
            ->groupBy('enrollments.section_id')->pluck('total', 'enrollments.section_id');

        return [
            'students' => $children->with([
                'currentEnrollment.section', 'latestFinalizedEvaluation.interpretation',
                'primaryGuardians' =>
                    // Loads at most one primary guardian for each displayed child.
                    fn ($guardians) => $guardians->limit(1),
            ])->orderBy('students.id')->paginate(CdwRecordFilters::pageSize())->withQueryString(),
            'sections' => $sections,
            'sectionCounts' => $counts,
            'allCount' => (clone $base)->count(),
        ];
    }

    // Shares the directory and needs-guardian filters before pagination.
    private function matchingChildren(string $search, ?User $worker, array $filters): Builder
    {
        $children = $worker === null ? Student::query() : $this->access->forCdw($worker);
        if ($search !== '') {
            $this->matchName($children, $search);
        }

        if ($worker !== null) {
            $children->where('is_active', true);
        }
        CdwRecordFilters::children($children, $filters);

        if (isset($filters['sex'])) {
            $children->where('students.sex', $filters['sex']);
        }
        if ($filters['needs_guardian'] ?? false) {
            $children->whereNotIn('students.id', Student::query()->withCompleteGuardian()->select('students.id'));
        }

        $sort = StudentAccountSort::tryFrom($filters['sort'] ?? '') ?? StudentAccountSort::NameAscending;
        $sort->apply($children);

        return $children;
    }

    // Pages the available guardians and parent logins, then loads their linked children's names.
    public function guardianChoices(Student $student, User $staff, string $search): LengthAwarePaginator
    {
        $scope = $staff->role === 'teacher' ? $this->access->forCdw($staff)->select('students.id') : null;
        $people = $this->guardianRows($student, $scope);
        if ($staff->role === 'super_admin') {
            $people->unionAll($this->parentAccountRows());
        }

        $choices = DB::query()->fromSub($people, 'choices');
        $this->matchName($choices, $search, ['first_name', 'last_name', 'email']);
        $page = $choices->orderBy('last_name')->orderBy('first_name')->orderBy('kind')->orderBy('id')
            ->paginate(config('kidlink.profiling.guardian_choice_page_size'), pageName: 'matches_page')->withQueryString();

        $idsByKind = $page->getCollection()->groupBy('kind')->map->pluck('id');
        $children = [
            GuardianChoiceKind::Guardian->value => $this->guardianChildNames($idsByKind->get(GuardianChoiceKind::Guardian->value, collect()), $scope),
            GuardianChoiceKind::Account->value => $this->accountChildNames($idsByKind->get(GuardianChoiceKind::Account->value, collect())),
        ];

        foreach ($page as $choice) {
            $choice->child_names = $children[$choice->kind]->get($choice->id, collect());
        }

        return $page;
    }

    // Selects unarchived guardians who do not have a current relationship to this child.
    private function guardianRows(Student $student, ?Builder $scope): QueryBuilder
    {
        return Guardian::query()->leftJoin('users', 'users.id', '=', 'guardians.user_id')
            ->whereDoesntHave('students', fn (Builder $children) => $children->whereKey($student->id))
            ->when($scope !== null, fn (Builder $guardians) => $guardians->whereNull('guardians.user_id')
                ->whereHas('students', fn (Builder $children) => $children->whereIn('students.id', $scope)))
            ->selectRaw('CAST(? AS varchar) AS kind', [GuardianChoiceKind::Guardian->value])
            ->addSelect('guardians.id', 'guardians.first_name', 'guardians.last_name', 'users.email', 'guardians.contact')
            ->toBase();
    }

    // Selects active parent logins that have never had a guardian profile.
    private function parentAccountRows(): QueryBuilder
    {
        return User::query()->where('role', 'parent')->where('is_active', true)
            ->whereDoesntHave('guardianProfile', fn (Builder $guardians) => $guardians->withTrashed())
            ->selectRaw('CAST(? AS varchar) AS kind', [GuardianChoiceKind::Account->value])
            ->addSelect('users.id', 'users.first_name', 'users.last_name', 'users.email', 'users.contact')
            ->toBase();
    }

    // Groups current child names by guardian, respecting the CDW's roster when present.
    private function guardianChildNames(Collection $ids, ?Builder $scope): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        $children = Student::query()->join('guardian_student', 'guardian_student.student_id', '=', 'students.id')
            ->whereIn('guardian_student.guardian_id', $ids)->whereNull('guardian_student.unlinked_at')
            ->when($scope !== null, fn (Builder $children) => $children->whereIn('students.id', $scope))
            ->select('guardian_student.guardian_id as choice_id');

        return $this->choiceChildNames($children);
    }

    // Groups child names by parent account using both legacy link formats.
    private function accountChildNames(Collection $ids): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        $links = DB::table('parent_student')->whereIn('parent_id', $ids)->select('parent_id', 'student_id')
            ->union(DB::table('students')->whereIn('parent_id', $ids)->select('parent_id', 'id'));
        $children = Student::query()->joinSub($links, 'parent_links', 'parent_links.student_id', '=', 'students.id')
            ->select('parent_links.parent_id as choice_id');

        return $this->choiceChildNames($children);
    }

    // Reads the display names in one query and groups them by the choice they belong to.
    private function choiceChildNames(Builder $children): Collection
    {
        return $children->addSelect('students.full_name', 'students.first_name', 'students.last_name')
            ->orderBy('students.last_name')->orderBy('students.first_name')->orderBy('students.id')
            ->get()->groupBy('choice_id')->map->pluck('name');
    }

    // Matches each search word against any of the provided name or email columns.
    private function matchName(Builder|QueryBuilder $query, string $search, array $columns = ['first_name', 'last_name']): void
    {
        $parts = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($parts as $part) {
            $query->where(function (Builder|QueryBuilder $names) use ($columns, $part): void {
                foreach ($columns as $column) {
                    $names->orWhereLike($column, '%'.$part.'%');
                }
            });
        }
    }
}
