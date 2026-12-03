<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\AnalyticsService;
use App\Modules\Expert\Services\RecommendationQueries;
use App\Modules\Analytics\Services\ChartNarrator;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    /**
     * How the student level tables can be ordered. "performance" leaves the
     * ranking the query produced untouched.
     */
    public const SORT_OPTIONS = ['section', 'name', 'performance'];

    public function __construct(private AnalyticsService $analytics) {}

    // Shows analytics for the selected child, section, or cohort.
    public function index(Request $request, RecommendationQueries $expert, ChartNarrator $narrator)
    {
        $allStudents = Student::whereRaw('is_active = true')->get();
        $availableSections = $this->analytics->availableSections($allStudents);

        $section = trim((string) $request->query('section', ''));
        if ($section !== '' && ! in_array($section, $availableSections, true)) {
            $section = '';
        }

        $sort = (string) $request->query('sort', 'section');
        if (! in_array($sort, self::SORT_OPTIONS, true)) {
            $sort = 'section';
        }

        $studentParam = $request->query('student');
        $hasStudent = $studentParam !== null && $studentParam !== ''
            && $allStudents->contains('id', (int) $studentParam);

        $scope = match (true) {
            $hasStudent => 'individual',
            $section !== '' => 'section',
            $request->query('scope') === 'all' => 'all',
            default => null,
        };

        if ($scope === null) {
            return view('admin.analytics-select', [
                'availableSections' => $availableSections,
                'allStudents' => $allStudents->sortBy('name')->values(),
            ]);
        }

        $students = $section === ''
            ? $allStudents->values()
            : $allStudents->where('class_name', $section)->values();


        $allScoredIds = $allStudents->pluck('id')->all();

        $studentOptions = $students;
        $selectedStudent = null;
        $studentId = $request->query('student');
        if ($studentId !== null && $studentId !== '') {
            $selectedStudent = $studentOptions->firstWhere('id', (int) $studentId);
        }

        if ($selectedStudent) {
            $students = collect([$selectedStudent]);
        }

        $scopedIds = match (true) {
            (bool) $selectedStudent => [$selectedStudent->id],
            $section !== '' => $students->pluck('id')->all(),
            default => null,
        };

        $recommendationIds = $scopedIds ?? $allStudents->pluck('id')->all();

        $system = $this->analytics->systemSummary();
        $summary = $this->analytics->summary($scopedIds);

        $roleGrowth = $this->analytics->roleGrowthTrend(6);
        $attendanceRate = $this->analytics->attendanceRateTrend($scopedIds, 6);
        $attendancePeriod = $this->analytics->attendancePeriod($scopedIds, (string) $request->query('att_mode', 'week'), $request->query('att_date'));
        $weeklyBreakdown = $attendancePeriod['rows'];
        // Keeps the rest of the filters when changing the chart period.
        $attendanceKeep = collect($request->query())->except(['att_mode', 'att_date'])->filter(fn ($value) => is_scalar($value))->all();
        $analyticsStudentIds = $scopedIds ?? $allStudents->pluck('id')->all();
        $gamePerformance = $this->analytics->gamePerformance($analyticsStudentIds);
        $eccdBands = $this->analytics->eccdBands($scopedIds);
        $gamePlayTrend = $this->analytics->gamePlayTrend($scopedIds, 8);
        $teacherWorkload = $this->analytics->teacherWorkload(10);
        $topStudents = $this->analytics->topStudents(8, $scopedIds);
        $needsSupport = $this->analytics->studentsNeedingSupport(8, $scopedIds);
        $classDistribution = $this->analytics->classDistribution(null);
        $recommendations = $expert->top($request->user(), $recommendationIds);
        $missingRecords = $expert->missing($request->user(), $recommendationIds);

        $breakdownIds = $scopedIds ?? $recommendationIds;
        $breakdown = collect($this->analytics->studentCategoryBreakdown($breakdownIds))
            ->keyBy('student_id');
        $sectionScores = $this->analytics->sectionScoreBreakdown($allScoredIds);

        // Attaches the category scores to both game ranking lists.
        $attachScores = function (array $rows) use ($breakdown) {
            // Reads the score summary for this ranked child.
            return array_map(function (array $row) use ($breakdown) {
                $scores = $breakdown->get($row['student_id']);

                return array_merge($row, [
                    'games' => $scores['games'] ?? [],
                    'domain_overall' => $scores['domain_overall'] ?? null,
                    'total_points' => $scores['total_points'] ?? 0,
                ]);
            }, $rows);
        };

        $topStudents = $attachScores($topStudents);
        $needsSupport = $attachScores($needsSupport);

        $topStudents = $this->analytics->sortStudentRows($topStudents, $sort);
        $needsSupport = $this->analytics->sortStudentRows($needsSupport, $sort);

        $sectionLegend = $this->analytics->sectionLegend($allStudents);
        $totalStudents = $allStudents->count();
        $dataQuality = [
            ['label' => __('analytics.dq_no_teacher'), 'count' => $system['unassigned_students'], 'severity' => $system['unassigned_students'] > 0 ? 'high' : 'ok'],
            ['label' => __('analytics.dq_no_parent'), 'count' => $system['unlinked_students'], 'severity' => $system['unlinked_students'] > 0 ? 'medium' : 'ok'],
            ['label' => __('analytics.dq_inactive_users'), 'count' => $system['inactive_users'], 'severity' => $system['inactive_users'] > 0 ? 'low' : 'ok'],
            ['label' => __('analytics.dq_teachers_no_students'), 'count' => max($system['teachers'] - $system['teachers_with_students'], 0), 'severity' => ($system['teachers'] - $system['teachers_with_students']) > 0 ? 'low' : 'ok'],
        ];

        $averageAge = $this->analytics->averageAge($scopedIds);
        // Applies the configured game accuracy label.
        $describe = fn($pct) => $this->analytics->describe((float) $pct);

        $gameRows = collect($gamePerformance)->filter()->map(static fn ($game, $name): array => [
            'game_type' => $name, 'avg_pct' => data_get($game, 'avg_pct', 0), 'plays' => data_get($game, 'attempts', 0)]);
        $narration = [
            'growth' => $narrator->roleGrowth($roleGrowth), 'attendance' => $narrator->monthlyRate($attendanceRate),
            'games' => $narrator->weeklyGames($gamePlayTrend), 'weekday' => $narrator->weekdayAbsences($weeklyBreakdown),
            'scaled' => $narrator->scaledBands($eccdBands), 'standard' => $narrator->standardBands($eccdBands),
            'popularity' => $narrator->gameScores($gameRows, []), 'top' => $narrator->topSection($topStudents),
            'classes' => $narrator->distribution(collect($classDistribution)->pluck('total', 'class_name')),
        ];

        return view('admin.analytics', compact(
            'narration',
            'students',
            'studentOptions',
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
            'gamePlayTrend',
            'teacherWorkload',
            'topStudents',
            'needsSupport',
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
}
