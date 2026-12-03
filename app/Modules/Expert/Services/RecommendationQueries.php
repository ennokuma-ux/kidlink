<?php

namespace App\Modules\Expert\Services;

use App\Models\Student;
use App\Models\User;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class RecommendationQueries
{
    // Uses the same child assignment and active year as the CDW records screens.
    public function __construct(private ChildAccess $access, private ActiveSchoolYear $years, private RuleGuide $guide) {}

    // Applies staff scope and gives pending recommendations the highest display priority.
    public function visible(User $actor): Builder
    {
        $query = ExpertRecommendation::query()->with(['student', 'section', 'schoolYear'])->withExists('interventionShare')
            ->orderByRaw('CASE status WHEN ? THEN 0 ELSE 1 END', [RecommendationStatus::Pending->value])
            ->orderByRaw("CASE severity WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
            ->orderByDesc('id');

        return match ($actor->role) {
            'teacher' => $query->whereIn('student_id', $this->access->forCdw($actor)->select('students.id')),
            'super_admin' => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }

    // Provides the list and bounded filter choices for the recommendation screen.
    public function page(User $actor, array $filters): array
    {
        $admin = $actor->role === 'super_admin';
        $sections = Section::query()->with('schoolYear');
        if ($admin && isset($filters['school_year'])) {
            $sections->where('school_year_id', $filters['school_year']);
        } elseif (! $admin) {
            $sections->where('school_year_id', $this->years->get()?->id)->where('teacher_id', $actor->id);
        }

        $pageSize = config('kidlink.expert.page_size');

        return [
            'recommendations' => $this->browse($actor, $filters),
            'sections' => $sections->orderBy('id')->paginate($pageSize, ['*'], 'sections_page')->withQueryString(),
            'years' => $admin ? SchoolYear::query()->orderByDesc('starts_on')->orderByDesc('id')
                ->paginate($pageSize, ['*'], 'years_page')->withQueryString() : null,
            'rules' => $admin ? ExpertRule::query()->orderBy('id')->get(['code', 'status']) : collect(),
            'admin' => $admin,
            'filters' => $filters,
            'guide' => $this->guide->rules(),
            'chips' => $this->guide->chips(),
        ];
    }

    // Paginates matching recommendations, limiting evaluation links to the specified child.
    public function browse(User $actor, array $filters): LengthAwarePaginator
    {
        $query = $this->visible($actor);
        $status = $filters['status'] ?? null;
        if ($status !== null) {
            $query->where('status', $status);
        } elseif (isset($filters['evaluation'])) {
            $query->whereJsonContains('facts_snapshot->evaluation_ids', (int) $filters['evaluation']);
        } elseif (($filters['tab'] ?? 'pending') === 'history') {
            $query->where('status', '!=', RecommendationStatus::Pending->value);
        } else {
            $query->where('status', RecommendationStatus::Pending->value);
        }

        $columns = ['section' => 'section_id', 'student' => 'student_id', 'severity' => 'severity', 'school_year' => 'school_year_id'];
        foreach ($columns as $filter => $column) {
            if (isset($filters[$filter])) {
                $query->where($column, $filters[$filter]);
            }
        }
        if (isset($filters['category']) || isset($filters['rule'])) {
            $query->whereHas('rule',
                // Applies the rule category and code filters to the related rule.
                function (Builder $rule) use ($filters): void {
                    foreach (['category' => 'category', 'rule' => 'code'] as $filter => $column) {
                        if (isset($filters[$filter])) {
                            $rule->where($column, $filters[$filter]);
                        }
                    }
                });
        }
        if (isset($filters['evaluation']) && $status !== null) {
            $query->whereJsonContains('facts_snapshot->evaluation_ids', (int) $filters['evaluation']);
        }

        if (isset($filters['age_group'])) {
            $query->whereHas('student',
                // Matches the child's calendar age independently of the recommendation's recorded section.
                fn (Builder $children) => CdwRecordFilters::age($children, $filters['age_group']));
        }

        $pageSize = $actor->role === 'teacher' ? CdwRecordFilters::pageSize() : config('kidlink.expert.page_size');

        return $query->paginate($pageSize)->withQueryString();
    }

    // Paginates children who are missing any of the three official record types.
    public function missing(User $actor, array $children): LengthAwarePaginator
    {
        $query = $actor->role === 'teacher' ? $this->access->forCdw($actor) : Student::query();
        $eccd = EccdEvaluation::query()->whereColumn('student_id', 'students.id')->finalized()->selectRaw('1')->toBase();
        $query->whereIntegerInRaw('students.id', $children)
            ->withExists([
                'attendances as has_attendance' =>
                    // Counts only published sheets as attendance evidence.
                    fn (Builder $attendance) => $attendance->submitted(),
                'gameScores as has_games',
            ])
            ->selectRaw('EXISTS ('.$eccd->toSql().') AS has_eccd', $eccd->getBindings());

        $missing = $query->getQuery()->newQuery()->fromSub($query->toBase(), 'record_coverage')
            ->where(
                // Shows a child whenever at least one record type is missing.
                fn ($coverage) => $coverage->whereRaw('NOT has_eccd OR NOT has_attendance OR NOT has_games')
            )->orderBy('last_name')->orderBy('first_name')->orderBy('id');

        return $missing->paginate($actor->role === 'teacher' ? CdwRecordFilters::pageSize() : config('kidlink.expert.page_size'), ['*'], 'missing_page')->withQueryString();
    }

    // Retrieves the highest priority pending recommendations for a dashboard cohort.
    public function top(User $actor, ?array $children = null): Collection
    {
        $year = $this->years->get();
        if ($year === null) {
            return collect();
        }

        $query = $this->visible($actor)->where('school_year_id', $year->id)->where('status', RecommendationStatus::Pending->value);
        if ($children !== null) {
            $query->whereIn('student_id', $children);
        }

        return $query->limit(config('kidlink.expert.dashboard_limit'))->get();
    }
}
