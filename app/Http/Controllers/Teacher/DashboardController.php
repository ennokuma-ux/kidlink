<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityAttendance;
use App\Models\Attendance;
use App\Games\GameProgress;
use App\Models\GameScore;
use App\Models\Student;
use App\Services\AnalyticsService;
use App\Modules\Expert\Services\RecommendationQueries;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\CdwRecordFilters;
use Carbon\Carbon;
use App\Modules\Analytics\Services\ChartNarrator;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    /**
     * How the student level rows can be ordered. "performance" leaves the
     * ranking the service already produced untouched.
     */
    public const SORT_OPTIONS = ['section', 'name', 'performance'];

    /** Fragments the dashboard can reload on their own, without recomputing the page. */
    public const PARTIALS = ['scores', 'levels'];

    public function __construct(private AnalyticsService $analytics) {}

    // Shows analytics and current game tiers for the selected CDW scope.
    public function index(Request $request, RecommendationQueries $expert, ChildAccess $access, GameProgress $gameProgress, ChartNarrator $narrator)
    {
        $teacherId = auth()->id();
        $today = Carbon::today();

        $filters = $request->validate(['age_group' => \App\Modules\Enrollment\EnrollmentRules::ageGroupRule()]);
        $roster = CdwRecordFilters::age($access->forCdw($request->user())->where('is_active', true), $filters['age_group'] ?? null);
        $allStudents = $roster->with('currentEnrollment.section')->orderBy('id')->get();
        $sectionLabels = $allStudents->keyBy('class_name');

        $totalStudents = $allStudents->count();

        $todayAttendance = Attendance::submitted()->whereDate('date', $today)
            ->whereIn('student_id', (clone $roster)->reorder()->select('students.id'))
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $presentToday = (int) ($todayAttendance['Present'] ?? 0);
        $absentToday = (int) ($todayAttendance['Absent'] ?? 0);

        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->addDays(6);

        $activitiesToday = Activity::where('teacher_id', $teacherId)
            ->where('day_of_week', $today->format('l'))
            ->whereBetween('week_start', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->count();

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
            return view('teacher.analytics-select', [
                'totalStudents' => $totalStudents,
                'presentToday' => $presentToday,
                'absentToday' => $absentToday,
                'activitiesToday' => $activitiesToday,
                'availableSections' => $availableSections,
                'allStudents' => app(\App\Modules\Profiling\Actions\SearchChildAccounts::class)->page(
                    clone $roster, trim($request->string('q')->toString()), max(1, $request->integer('page', 1)),
                    CdwRecordFilters::pageSize(), ['students.*'],
                )->withQueryString(),
                'sectionLabels' => $sectionLabels,
                'sectionLegend' => $this->analytics->sectionLegend($allStudents),
            ]);
        }

        $students = $section === ''
            ? $allStudents->values()
            : $allStudents->where('class_name', $section)->values();

        $sectionStudentIds = $students->pluck('id')->all();

        $selectedStudent = null;
        $studentId = $request->query('student');
        if ($studentId !== null && $studentId !== '') {
            $selectedStudent = $students->firstWhere('id', (int) $studentId);
        }

        if ($selectedStudent) {
            $students = collect([$selectedStudent]);
        }

        $studentIds = $students->pluck('id')->all();

        $sectionByStudent = $allStudents
            // Indexes the section label for each child in the CDW roster.
            ->mapWithKeys(fn (Student $student) => [$student->id => $student->class_name])
            ->all();

        $summary = $this->analytics->summary($studentIds);
        $eccdBands = $this->analytics->eccdBands($studentIds);
        $attendanceRate = $this->analytics->attendanceRateTrend($studentIds, 6);

        $attendanceRoster = (clone $roster)->reorder();
        if ($section !== '') {
            $attendanceRoster->where('class_name', $section);
        }
        if ($selectedStudent !== null) {
            $attendanceRoster->whereKey($selectedStudent->id);
        }
        $attendanceStudents = $this->analytics->attendancePage($attendanceRoster, $sort);
        $attendancePeriod = $this->analytics->attendancePeriod($studentIds, (string) $request->query('att_mode', 'week'), $request->query('att_date'));
        $weeklyBreakdown = $attendancePeriod['rows'];
        $attendanceKeep = collect($request->query())->except(['att_mode', 'att_date'])->filter(fn ($value) => is_scalar($value))->all();
        $gamePerformance = $this->analytics->gamePerformance($studentIds);
        $gamePlayTrend = $this->analytics->gamePlayTrend($studentIds, 8);
        $scores = $this->scoreData($request, $roster, $sectionLabels, $availableSections, $section, $selectedStudent, $sort);

        $levelStudentId = $request->query('level_student', $selectedStudent?->id);
        $levelStudent = $allStudents->firstWhere('id', (int) $levelStudentId);
        $levelProgress = $this->levelProgress($levelStudent ? [$levelStudent->id] : []);
        $currentGameLevels = $levelStudent ? ($gameProgress->forStudents([$levelStudent->id], AnalyticsService::GAME_TYPES)[$levelStudent->id] ?? []) : [];
        $recommendations = $expert->topByChild($request->user(), $studentIds);
        $missingRecords = $expert->missing($request->user(), $studentIds);
        $topicStandings = [];
        $topicLeaderboards = [];
        if (! $selectedStudent) {
            $topicStandings = $this->analytics->topicStandings($studentIds, 4, ['Game', 'Domain']);
            $topicLeaderboards = $this->analytics->topicLeaderboards($sectionStudentIds, $sectionByStudent);
        }
        $topicType = strtolower((string) $request->query('topic_type', 'all'));
        if (! in_array($topicType, ['all', 'game', 'eccd'], true)) $topicType = 'all';

        $ageDistribution = $selectedStudent ? [] : $this->ageDistribution($studentIds);
        $ageColors = array_map([Student::class, 'colorForSection'], array_keys(\App\Support\SectionPlacement::ranges()));
        $sectionLegend = $this->analytics->sectionLegend($allStudents);
        $narration = [
            'attendance' => $narrator->monthlyRate($attendanceRate), 'weekday' => $narrator->weekdayAbsences($weeklyBreakdown),
            'scaled' => $narrator->scaledBands($eccdBands), 'standard' => $narrator->standardBands($eccdBands),
            'age' => $narrator->distribution($ageDistribution), 'games' => $narrator->weeklyGames($gamePlayTrend),
            'top' => $narrator->topPerformer($topicLeaderboards, array_column(\App\Games\GameCatalog::all(), 'name', 'slug')),
        ];
        return view('teacher.dashboard', $scores + compact(
            'narration',
            'totalStudents',
            'presentToday',
            'absentToday',
            'activitiesToday',
            'students',
            'selectedStudent',
            'summary',
            'attendanceRate',
            'weeklyBreakdown',
            'attendancePeriod',
            'attendanceKeep',
            'eccdBands',
            'ageDistribution',
            'ageColors',
            'gamePerformance',
            'gamePlayTrend',
            'attendanceStudents',
            'levelProgress',
            'currentGameLevels',
            'levelStudent',
            'topicType',
            'recommendations',
            'missingRecords',
            'topicStandings',
            'topicLeaderboards',
            'scope',
            'section',
            'sort',
            'availableSections',
            'sectionByStudent',
            'sectionLegend',
            'sectionLabels'
        ));
    }

    // Counts children by calendar-month age in the selected analytics scope.
    private function ageDistribution(array $studentIds): array
    {
        $children = Student::query()->whereIntegerInRaw('id', $studentIds);
        $today = Carbon::today();
        $buckets = [];

        foreach (\App\Support\SectionPlacement::ranges() as $range) {
            [$oldest, $end] = \App\Support\SectionPlacement::birthDates($range['min'], $range['max'], $today);
            $buckets[__('age_groups.'.$range['label'])] = (clone $children)
                ->where('date_of_birth', '>=', $oldest)->where('date_of_birth', '<', $end)->count();
        }

        return $buckets;
    }

    private function activityPerformance(array $studentIds): array
    {
        if (empty($studentIds)) {
            return [];
        }

        return ActivityAttendance::whereIn('student_id', $studentIds)
            ->join('activities', 'activity_attendance.activity_id', '=', 'activities.id')
            ->selectRaw('activities.type, COUNT(*) as attempts, AVG(activity_attendance.score) as avg_score')
            ->groupBy('activities.type')
            ->orderByDesc('avg_score')
            ->get()
            // Prepares the scoped display data.
            ->map(fn($row) => [
                'type' => $row->type,
                'attempts' => (int) $row->attempts,
                'avg_score' => (float) $row->avg_score,
            ])
            ->values()
            ->all();
    }

    /**
     * How many students have reached each level, per game.
     */
    private function levelProgress(array $studentIds): array
    {
        if (empty($studentIds)) {
            return [];
        }

        $rows = GameScore::whereIn('student_id', $studentIds)
            ->selectRaw('game_type, level, COUNT(DISTINCT student_id) as students')
            ->groupBy('game_type', 'level')
            ->toBase()
            ->get()
            ->groupBy('game_type');

        $progress = [];
        foreach (AnalyticsService::GAME_TYPES as $game) {
            $levels = [];
            foreach ($rows->get($game, collect()) as $row) {
                $levels[(int) $row->level] = (int) $row->students;
            }
            ksort($levels);
            $progress[$game] = $levels;
        }

        return $progress;
    }

    // Reloads the CDW's score or level fragment, with current tiers in the level fragment.
    public function partial(Request $request, string $name, ChildAccess $access, GameProgress $gameProgress)
    {
        abort_unless(in_array($name, self::PARTIALS, true), 404);

        $filters = $request->validate(['age_group' => \App\Modules\Enrollment\EnrollmentRules::ageGroupRule()]);
        $children = CdwRecordFilters::age($access->forCdw($request->user())->where('is_active', true), $filters['age_group'] ?? null);

        if ($name === 'levels') {
            $levelId = $request->query('level_student', $request->query('student'));
            $levelStudent = ($levelId !== null && $levelId !== '')
                ? $children
                    ->find((int) $levelId, ['id', 'first_name', 'last_name', 'full_name'])
                : null;

            return view('teacher.dashboard.partials.levels-body', [
                'levelStudent' => $levelStudent,
                'levelProgress' => $this->levelProgress($levelStudent ? [$levelStudent->id] : []),
                'currentGameLevels' => $levelStudent ? ($gameProgress->forStudents([$levelStudent->id], AnalyticsService::GAME_TYPES)[$levelStudent->id] ?? []) : [],
            ]);
        }

        $sectionLabels = CdwRecordFilters::sections($request->user()->id)->keyBy('name');
        $classNames = (clone $children)->whereNotNull('class_name')->distinct()->pluck('class_name');
        $availableSections = $this->analytics->availableSections($classNames->map(
            // Adapts distinct class labels to the shared analytics ordering.
            fn (string $name) => ['class_name' => $name]));

        $section = trim((string) $request->query('section', ''));
        if ($section !== '' && ! in_array($section, $availableSections, true)) {
            $section = '';
        }

        $sort = (string) $request->query('sort', 'section');
        if (! in_array($sort, self::SORT_OPTIONS, true)) {
            $sort = 'section';
        }

        $studentParam = $request->query('student');
        $selectedStudent = ($studentParam !== null && $studentParam !== '')
            ? ($section === '' ? clone $children : (clone $children)->where('class_name', $section))->find((int) $studentParam)
            : null;

        return view('teacher.dashboard.partials.scores',
            $this->scoreData($request, $children, $sectionLabels, $availableSections, $section, $selectedStudent, $sort)
            + ['availableSections' => $availableSections]
        );
    }

    // Loads scores and placements for only the displayed category-score page.
    private function scoreData(
        Request $request,
        Builder $roster,
        Collection $sectionLabels,
        array $availableSections,
        string $section,
        ?Student $selectedStudent,
        string $sort
    ): array {
        $scoreSection = trim((string) $request->query('score_section', $section));
        if ($scoreSection !== '' && ! in_array($scoreSection, $availableSections, true)) {
            $scoreSection = '';
        }

        $scoreStudentId = $request->query('score_student', $selectedStudent?->id);
        $children = (clone $roster)->reorder();
        if ($scoreSection !== '') {
            $children->where('class_name', $scoreSection);
        }
        $scoreStudent = $scoreStudentId ? (clone $children)->find((int) $scoreStudentId) : null;
        if ($scoreStudent !== null) {
            $children->whereKey($scoreStudent->id);
        }
        $size = CdwRecordFilters::pageSize();
        $page = min(max(1, $request->integer('score_page', 1)), max(1, (int) ceil((clone $children)->count() / $size)));
        $pager = $this->analytics->orderStudentQuery($children, $sort)
            ->with('currentEnrollment.section')->paginate($size, ['students.*'], 'score_page', $page)
            ->withPath(route('teacher.dashboard'))->withQueryString();
        $pageStudents = $pager->getCollection();
        $rows = $this->analytics->studentCategoryBreakdown($pageStudents->modelKeys(), $pageStudents);
        $pager->setCollection(collect($rows));

        return [
            'scoreRows' => $rows,
            'scorePager' => $pager,
            'scoreSection' => $scoreSection,
            'scoreStudent' => $scoreStudent,
            'scorePlacements' => $pageStudents->keyBy('id'),
            'scoreSectionLabels' => $sectionLabels,
        ];
    }
}
