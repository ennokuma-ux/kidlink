<?php

namespace App\Modules\Expert\Services;

use App\Models\Student;
use App\Models\User;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Severity;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as SqlBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class RecommendationQueries
{
    private const PENDING_RANK = 'CASE status WHEN ? THEN 0 ELSE 1 END';

    private const SEVERITY_RANK = 'CASE severity WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END';

    private const RANK_BINDINGS = [RecommendationStatus::Pending->value, Severity::High->value, Severity::Medium->value];

    private const CARD_RELATIONS = ['student.currentEnrollment.section', 'section', 'schoolYear'];

    // Uses the same child assignment and active year as the CDW records screens.
    public function __construct(private ChildAccess $access, private ActiveSchoolYear $years, private RuleGuide $guide) {}

    // Applies staff scope and gives pending recommendations the highest display priority.
    public function visible(User $actor): Builder
    {
        $query = ExpertRecommendation::query()->with(self::CARD_RELATIONS)->withExists('interventionShare')
            ->orderByRaw(self::PENDING_RANK.', '.self::SEVERITY_RANK, self::RANK_BINDINGS)->orderByDesc('id');

        return match ($actor->role) {
            'teacher' => $query->whereIn('student_id', $this->access->forCdw($actor)->select('students.id')),
            'super_admin' => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }

    // Counts pending recommendations and ranks rules by priority and affected children.
    public function dashboard(User $actor): array
    {
        $pending = $this->visible($actor)->reorder()->where('status', RecommendationStatus::Pending->value);
        $rules = (clone $pending)->toBase()->select('rule_id')->groupBy('rule_id')
            ->selectRaw('COUNT(DISTINCT student_id) AS children, MIN('.self::SEVERITY_RANK.') AS severity_rank', [
                Severity::High->value, Severity::Medium->value,
            ])->orderBy('severity_rank')->orderByDesc('children')->orderBy('rule_id')
            ->limit(config('kidlink.dashboard.top_rules'))->get();
        $details = ExpertRule::query()->whereKey($rules->pluck('rule_id')->all())->get()->keyBy('id');

        return [
            'pending' => $pending->count(),
            'active_rules' => ExpertRule::query()->where('active', true)->count(),
            'rules' => $rules->filter(
                // Skips a rule if it disappeared after the summary query.
                fn (stdClass $row): bool => $details->has($row->rule_id)
            )->map(
                // Attaches the rules in the database's priority order.
                fn (stdClass $row): array => ['rule' => $details[$row->rule_id], 'children' => (int) $row->children, 'high' => (int) $row->severity_rank === 0]
            ),
        ];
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
        $recommendations = $this->browse($actor, $filters);
        $groups = $recommendations->getCollection();
        if (isset($filters['student']) && $groups->isNotEmpty()) {
            $summary = $this->groupSummaries($this->filtered($actor, $filters))->first();
            $groups = $summary === null ? collect() : collect([$this->childGroup($summary, $groups)]);
        }

        return [
            'recommendations' => $recommendations,
            'groups' => $groups,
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

    // Pages matching children, or individual recommendations when a child is selected.
    public function browse(User $actor, array $filters): LengthAwarePaginator
    {
        $query = $this->filtered($actor, $filters);
        $pageSize = $actor->role === 'teacher' ? CdwRecordFilters::pageSize() : config('kidlink.expert.page_size');

        if (isset($filters['student'])) {
            return $query->paginate($pageSize)->withQueryString();
        }

        return $this->groupPage($query, $pageSize, 'page');
    }

    // Applies all recommendation filters within the actor's child scope.
    private function filtered(User $actor, array $filters): Builder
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
                // Matches the selected rule category and code when supplied.
                fn (Builder $rule) => $rule->where(array_filter([
                    'category' => $filters['category'] ?? null,
                    'code' => $filters['rule'] ?? null,
                ])));
        }
        if (isset($filters['evaluation']) && $status !== null) {
            $query->whereJsonContains('facts_snapshot->evaluation_ids', (int) $filters['evaluation']);
        }

        if (isset($filters['age_group'])) {
            $query->whereHas('student',
                // Matches the child's calendar age independently of the recommendation's recorded section.
                fn (Builder $children) => CdwRecordFilters::age($children, $filters['age_group']));
        }

        return $query;
    }

    // Aggregates matching recommendations per child before pagination.
    private function groupSummaries(Builder $query): SqlBuilder
    {
        $summary = (clone $query)->reorder()->toBase()->select('student_id')
            ->selectRaw('MIN('.self::PENDING_RANK.') AS pending_rank, MIN('.self::SEVERITY_RANK.') AS severity_rank', self::RANK_BINDINGS)
            ->selectRaw('MAX(id) AS newest_id, COUNT(*) AS total')->groupBy('student_id');
        foreach (Severity::cases() as $severity) {
            $summary->selectRaw("SUM(CASE severity WHEN ? THEN 1 ELSE 0 END) AS severity_{$severity->value}", [$severity->value]);
        }
        foreach (RecommendationStatus::cases() as $status) {
            $summary->selectRaw("SUM(CASE status WHEN ? THEN 1 ELSE 0 END) AS status_{$status->value}", [$status->value]);
        }

        return $summary;
    }

    // Loads ranked items only for children on the current group page.
    private function groupPage(Builder $query, int $pageSize, string $pageName, bool $compact = false): LengthAwarePaginator
    {
        $page = $this->groupSummaries($query)->orderBy('pending_rank')->orderBy('severity_rank')->orderByDesc('newest_id')
            ->paginate($pageSize, ['*'], $pageName)->withQueryString();
        if ($page->isEmpty()) {
            return $page;
        }

        $ranked = (clone $query)->reorder()->whereIntegerInRaw('student_id', $page->pluck('student_id')->all());
        if ($compact) {
            $ranked->select('id', 'student_id', 'severity', 'rule_snapshot');
        }
        $ranked
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY student_id ORDER BY '.self::PENDING_RANK.', '.self::SEVERITY_RANK.', id DESC) AS item_rank', self::RANK_BINDINGS);
        $items = ExpertRecommendation::query()->fromSub($ranked, 'expert_recommendations')
            ->where('item_rank', '<=', config('kidlink.expert.group_item_limit'))->orderBy('item_rank')
            ->with($compact ? ['student'] : self::CARD_RELATIONS)
            ->withCasts(['intervention_share_exists' => 'bool']);

        $byStudent = $items->get()->groupBy('student_id');

        return $page->setCollection($page->getCollection()->filter(
            // Drops children whose matching items changed between the two queries.
            fn (stdClass $summary) => $byStudent->has($summary->student_id)
        )->values()->map(
            // Keeps the SQL group order while attaching the displayed recommendations.
            fn (stdClass $summary) => $this->childGroup($summary, $byStudent->get($summary->student_id))
        ));
    }

    // Builds the child card data, including counts for items beyond the preview.
    private function childGroup(stdClass $summary, Collection $items): array
    {
        $severities = [];
        $statuses = [];
        foreach (Severity::cases() as $severity) {
            $severities[$severity->value] = (int) $summary->{"severity_{$severity->value}"};
        }
        foreach (RecommendationStatus::cases() as $status) {
            $statuses[$status->value] = (int) $summary->{"status_{$status->value}"};
        }

        return [
            'student' => $items->first()->student,
            'total' => (int) $summary->total,
            'severities' => array_filter($severities),
            'statuses' => array_filter($statuses),
            'items' => $items,
        ];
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

        return $missing->paginate(config('kidlink.expert.panel_page_size'), ['*'], 'missing_page')->withQueryString();
    }

    // Pages the highest priority children with pending recommendations in the active year.
    public function topByChild(User $actor, ?array $children = null): LengthAwarePaginator
    {
        $query = $this->visible($actor)->where('school_year_id', $this->years->get()?->id)
            ->where('status', RecommendationStatus::Pending->value);
        if ($children !== null) {
            $query->whereIntegerInRaw('student_id', $children);
        }

        return $this->groupPage($query, config('kidlink.expert.panel_page_size'), 'rec_page', compact: true);
    }
}
