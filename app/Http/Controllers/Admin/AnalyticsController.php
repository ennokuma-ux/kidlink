<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Analytics\Services\ChartNarrator;
use App\Modules\Enrollment\EnrollmentRules;
use App\Modules\Eccd\Services\EccdAnalytics;
use App\Modules\Expert\Services\RecommendationQueries;
use App\Modules\Profiling\Actions\SearchChildAccounts;
use App\Modules\Profiling\CdwRecordFilters;
use App\Services\AnalyticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AnalyticsController extends Controller
{
    // Lists the supported SQL sort orders for student rankings.
    public const SORT_OPTIONS = ['section', 'name', 'performance'];

    // Shares analytics queries across the admin views.
    public function __construct(private AnalyticsService $analytics) {}

    // Shows analytics for the selected child, section, or cohort.
    public function index(Request $request, RecommendationQueries $expert, ChartNarrator $narrator, EccdAnalytics $eccd): View
    {
        $roster = Student::query()->where('is_active', true);
        $sectionStats = (clone $roster)
            ->selectRaw("COALESCE(NULLIF(class_name, ''), ?) AS section_key, COUNT(*) AS total, MAX(id) AS sample_id", [Student::UNASSIGNED_SECTION])
            ->groupBy('section_key')->orderBy('section_key')->toBase()->get();
        $availableSections = $this->analytics->availableSections($sectionStats->where('section_key', '!=', Student::UNASSIGNED_SECTION)->map(
            // Adapts the occupied section keys to the shared section ordering.
            fn (object $row): array => ['class_name' => $row->section_key]
        ));
        $sectionCounts = $sectionStats->pluck('total', 'section_key');

        $section = trim((string) $request->query('section', ''));
        if ($section !== '' && ! in_array($section, $availableSections, true)) {
            $section = '';
        }

        $sort = (string) $request->query('sort', 'section');
        if (! in_array($sort, self::SORT_OPTIONS, true)) {
            $sort = 'section';
        }

        $studentId = $request->integer('student');
        $selectedStudent = $studentId > 0 ? (clone $roster)->find($studentId) : null;
        if ($section !== '' && $selectedStudent?->class_name !== $section) {
            $selectedStudent = null;
        }

        $scope = match (true) {
            $selectedStudent !== null => 'individual',
            $section !== '' => 'section',
            $request->query('scope') === 'all' => 'all',
            default => null,
        };

        if ($scope === null) {
            return $this->chooser($request, $roster, $availableSections, $sectionStats, $sectionCounts);
        }

        $allScoredIds = $roster->pluck('id')->all();
        $totalStudents = count($allScoredIds);
        $scopedIds = match (true) {
            $selectedStudent !== null => [$selectedStudent->id],
            $section !== '' => (clone $roster)->where('class_name', $section)->pluck('id')->all(),
            default => null,
        };
        $analyticsStudentIds = $scopedIds ?? $allScoredIds;
        $scopeCount = count($analyticsStudentIds);

        $system = $this->analytics->systemSummary();
        $summary = $this->analytics->summary($scopedIds);

        $roleGrowth = $this->analytics->roleGrowthTrend(6);
        $attendanceRate = $this->analytics->attendanceRateTrend($scopedIds, 6);
        $attendancePeriod = $this->analytics->attendancePeriod($scopedIds, (string) $request->query('att_mode', 'week'), $request->query('att_date'));
        $weeklyBreakdown = $attendancePeriod['rows'];
        $attendanceKeep = collect($request->query())->except(['att_mode', 'att_date'])->filter(
            // Keeps scalar query parameters when switching the attendance period.
            fn ($value) => is_scalar($value)
        )->all();
        $gamePerformance = $this->analytics->gamePerformance($analyticsStudentIds);
        $eccdBands = $this->analytics->eccdBands($scopedIds);
        $assessmentCount = $eccd->count($analyticsStudentIds);
        $gamePlayTrend = $this->analytics->gamePlayTrend($scopedIds, 8);
        $teacherWorkload = $this->analytics->teacherWorkload();
        $topStudents = $this->analytics->topStudents($scopedIds, $sort);
        $needsSupport = $this->analytics->studentsNeedingSupport($scopedIds, $sort);
        $firstTopPage = $topStudents->onFirstPage() ? $topStudents : $this->analytics->topStudents($scopedIds, $sort, page: 1);
        $lowestAccuracy = $selectedStudent === null ? $this->analytics->lowestStudentAccuracy($scopedIds) : null;
        $this->analytics->attachRankingScores($topStudents, $needsSupport);
        $classDistribution = $this->analytics->classDistribution(null);
        $recommendations = $expert->topByChild($request->user(), $analyticsStudentIds);
        $missingRecords = $expert->missing($request->user(), $analyticsStudentIds);
        $sectionScores = $this->analytics->sectionScoreBreakdown($allScoredIds);
        $sectionLegend = $this->analytics->sectionLegendFromCounts($sectionCounts);
        $dataQuality = [
            ['label' => __('analytics.dq_no_teacher'), 'count' => $system['unassigned_students'], 'severity' => $system['unassigned_students'] > 0 ? 'high' : 'ok'],
            ['label' => __('analytics.dq_no_parent'), 'count' => $system['unlinked_students'], 'severity' => $system['unlinked_students'] > 0 ? 'medium' : 'ok'],
            ['label' => __('analytics.dq_inactive_users'), 'count' => $system['inactive_users'], 'severity' => $system['inactive_users'] > 0 ? 'low' : 'ok'],
            ['label' => __('analytics.dq_teachers_no_students'), 'count' => max($system['teachers'] - $system['teachers_with_students'], 0), 'severity' => ($system['teachers'] - $system['teachers_with_students']) > 0 ? 'low' : 'ok'],
        ];

        $averageAge = $this->analytics->averageAge($scopedIds);
        // Applies the configured game accuracy label.
        $describe = fn($pct) => $this->analytics->describe((float) $pct);

        $gameRows = collect($gamePerformance)->filter()->map(
            // Supplies play counts and accuracy for the chart narration.
            static fn ($game, $name): array => [
                'game_type' => $name, 'avg_pct' => data_get($game, 'avg_pct', 0), 'plays' => data_get($game, 'attempts', 0),
            ]
        );
        $narration = [
            'growth' => $narrator->roleGrowth($roleGrowth), 'attendance' => $narrator->monthlyRate($attendanceRate),
            'games' => $narrator->weeklyGames($gamePlayTrend), 'weekday' => $narrator->weekdayAbsences($weeklyBreakdown),
            'scaled' => $narrator->scaledBands($eccdBands), 'standard' => $narrator->standardBands($eccdBands),
            'popularity' => $narrator->gameScores($gameRows, []), 'top' => $narrator->topSection($firstTopPage->getCollection()),
            'classes' => $narrator->distribution(collect($classDistribution)->pluck('total', 'class_name')),
        ];

        return view('admin.analytics', compact(
            'narration',
            'scopeCount',
            'selectedStudent',
            'system',
            'summary',
            'roleGrowth',
            'attendanceRate',
            'weeklyBreakdown',
            'attendancePeriod',
            'attendanceKeep',
            'gamePerformance',
            'eccdBands',
            'assessmentCount',
            'gamePlayTrend',
            'teacherWorkload',
            'topStudents',
            'needsSupport',
            'lowestAccuracy',
            'classDistribution',
            'sectionScores',
            'recommendations',
            'missingRecords',
            'dataQuality',
            'averageAge',
            'describe',
            'scope',
            'section',
            'sort',
            'availableSections',
            'sectionLegend',
            'totalStudents'
        ));
    }

    // Loads the chooser page and one current placement label per occupied section.
    private function chooser(Request $request, Builder $roster, array $availableSections, Collection $sectionStats, Collection $sectionCounts): View
    {
        $filters = $request->validate(['age_group' => EnrollmentRules::ageGroupRule()]);
        $placements = (clone $roster)->with('currentEnrollment.section')
            ->whereIntegerInRaw('id', $sectionStats->whereIn('section_key', $availableSections)->pluck('sample_id')->all())
            ->get()->keyBy('class_name');
        $children = CdwRecordFilters::age($roster, $filters['age_group'] ?? null)->with('currentEnrollment.section');

        return view('admin.analytics-select', [
            'availableSections' => $availableSections,
            'allStudents' => app(SearchChildAccounts::class)->page(
                $children, trim($request->string('q')->toString()), max(1, $request->integer('page', 1)),
                CdwRecordFilters::pageSize(),
            )->withQueryString(),
            'totalStudents' => $sectionCounts->sum(),
            'sectionLabels' => $placements,
            'sectionCounts' => $sectionCounts->all(),
        ]);
    }
}
