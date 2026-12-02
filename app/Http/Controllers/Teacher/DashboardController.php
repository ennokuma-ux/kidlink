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
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    /**
     * How the student level rows can be ordered. "performance" leaves the
     * ranking the service already produced untouched.
     */
    public const SORT_OPTIONS = ['section', 'name', 'performance'];

    /** Students per page in the "score by category per student" table. */
    public const SCORES_PER_PAGE = 8;

    /** Fragments the dashboard can reload on their own, without recomputing the page. */
    public const PARTIALS = ['scores', 'levels'];

    public function __construct(private AnalyticsService $analytics) {}

    // Shows analytics and current game tiers for the selected CDW scope.
    public function index(Request $request, RecommendationQueries $expert, ChildAccess $access, GameProgress $gameProgress)
    {
        $teacherId = auth()->id();
        $today = Carbon::today();

        $allStudents = $access->forCdw($request->user())->where('is_active', true)->orderBy('id')->get();

        $totalStudents = $allStudents->count();

        $todayAttendance = Attendance::submitted()->whereDate('date', $today)
            ->whereIn('student_id', $allStudents->pluck('id'))
            ->get();
        $presentToday = $todayAttendance->where('status', 'Present')->count();
        $absentToday = $todayAttendance->where('status', 'Absent')->count();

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
                'allStudents' => $allStudents->sortBy('name')->values(),
            ]);
        }

        $students = $section === ''
            ? $allStudents->values()
            : $allStudents->where('class_name', $section)->values();

        $allStudentIds = $allStudents->pluck('id')->all();

        $sectionStudentIds = $students->pluck('id')->all();

        $studentOptions = $students;
        $selectedStudent = null;
        $studentId = $request->query('student');
        if ($studentId !== null && $studentId !== '') {
            $selectedStudent = $studentOptions->firstWhere('id', (int) $studentId);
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

        $attendanceStudents = $this->analytics->attendanceByStudent(
            $this->analytics->orderStudents($students, $sort)
        );
        if ($sort === 'performance') {
            // Orders rows by lowest recorded rate and then by child ID.
            usort($attendanceStudents, fn ($a, $b) => [$a['rate'] === null, $a['rate'] ?? 0, $a['student_id']] <=> [$b['rate'] === null, $b['rate'] ?? 0, $b['student_id']]);
        }
        $attendancePeriod = $this->analytics->attendancePeriod($studentIds, (string) $request->query('att_mode', 'week'), $request->query('att_date'));
        $weeklyBreakdown = $attendancePeriod['rows'];
        $attendanceKeep = collect($request->query())->except(['att_mode', 'att_date'])->filter(fn ($value) => is_scalar($value))->all();
        $gamePerformance = $this->analytics->gamePerformance($studentIds);
        $gamePlayTrend = $this->analytics->gamePlayTrend($studentIds, 8);
        $scores = $this->scoreData($request, $allStudents, $availableSections, $section, $selectedStudent, $sort);

        $levelStudentOptions = $allStudents->sortBy('name')->values();
        $levelStudentId = $request->query('level_student', $selectedStudent?->id);
        $levelStudent = $allStudents->firstWhere('id', (int) $levelStudentId);
        $levelProgress = $this->levelProgress($levelStudent ? [$levelStudent->id] : []);
        $currentGameLevels = $levelStudent ? ($gameProgress->forStudents([$levelStudent->id], AnalyticsService::GAME_TYPES)[$levelStudent->id] ?? []) : [];
        $recommendations = $expert->top($request->user(), $studentIds);
        $missingRecords = $expert->missing($request->user(), $studentIds);
        $topicStandings = [];
        $topicLeaderboards = [];
        if (! $selectedStudent) {
            $topicStandings = $this->analytics->topicStandings($studentIds, 4, ['Game', 'Domain']);
            $topicLeaderboards = $this->analytics->topicLeaderboards($sectionStudentIds, $sectionByStudent);
        }
        $topicType = strtolower((string) $request->query('topic_type', 'all'));
        if (! in_array($topicType, ['all', 'game', 'eccd'], true)) $topicType = 'all';

        $enrollmentTrend = $selectedStudent ? [] : $this->enrollmentTrend($teacherId, $section);
        $ageDistribution = $selectedStudent ? [] : $this->ageDistribution($students);
        $sectionLegend = $this->analytics->sectionLegend($allStudents);

        return view('teacher.dashboard', $scores + compact(
            'totalStudents',
            'presentToday',
            'absentToday',
            'activitiesToday',
            'students',
            'studentOptions',
            'selectedStudent',
            'summary',
            'attendanceRate',
            'weeklyBreakdown',
            'attendancePeriod',
            'attendanceKeep',
            'eccdBands',
            'enrollmentTrend',
            'ageDistribution',
            'gamePerformance',
            'gamePlayTrend',
            'attendanceStudents',
            'levelProgress',
            'currentGameLevels',
            'levelStudent',
            'levelStudentOptions',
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
            'sectionLegend'
        ));
    }

    private function enrollmentTrend(int $teacherId, string $section = ''): array
    {
        $first = Carbon::today()->startOfMonth()->subMonths(5);

        $query = Student::where('teacher_id', $teacherId)
            ->whereBetween('enrolled_date', [$first, Carbon::today()->endOfMonth()]);

        if ($section !== '') {
            $query->where('class_name', $section);
        }

        $perMonth = [];
        foreach ($query->toBase()->get(['enrolled_date']) as $row) {
            $key = Carbon::parse($row->enrolled_date)->format('Y-m');
            $perMonth[$key] = ($perMonth[$key] ?? 0) + 1;
        }

        $series = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::today()->startOfMonth()->subMonths($i);
            $series[] = [
                'month' => $month->format('M Y'),
                'total' => $perMonth[$month->format('Y-m')] ?? 0,
            ];
        }

        return $series;
    }

    private function ageDistribution($students): array
    {
        $buckets = ['2 years' => 0, '3 years' => 0, '4 years' => 0, '5 years' => 0, '6+ years' => 0];

        foreach ($students as $student) {
            $age = $student->age;
            if ($age <= 2) {
                $buckets['2 years']++;
            } elseif ($age === 3) {
                $buckets['3 years']++;
            } elseif ($age === 4) {
                $buckets['4 years']++;
            } elseif ($age === 5) {
                $buckets['5 years']++;
            } else {
                $buckets['6+ years']++;
            }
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

        $children = $access->forCdw($request->user())->where('is_active', true);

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

        $allStudents = $children
            ->get(['id', 'first_name', 'last_name', 'full_name', 'class_name']);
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
        $selectedStudent = ($studentParam !== null && $studentParam !== '')
            ? ($section === '' ? $allStudents : $allStudents->where('class_name', $section))->firstWhere('id', (int) $studentParam)
            : null;

        return view('teacher.dashboard.partials.scores',
            $this->scoreData($request, $allStudents, $availableSections, $section, $selectedStudent, $sort)
            + ['availableSections' => $availableSections]
        );
    }

    /**
     * Everything the category score table needs. Students are ordered and cut
     * to the requested page first, so only that page's scores are ever loaded.
     */
    private function scoreData(
        Request $request,
        Collection $allStudents,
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
        $scoreStudents = $scoreSection !== '' ? $allStudents->where('class_name', $scoreSection) : $allStudents;
        $scoreStudent = $scoreStudents->firstWhere('id', (int) $scoreStudentId);

        $ordered = $this->analytics->orderStudents(
            $scoreStudent ? collect([$scoreStudent]) : $scoreStudents->values(),
            $sort
        );

        $perPage = self::SCORES_PER_PAGE;
        $total = $ordered->count();
        $page = min(max(1, (int) $request->query('score_page', 1)), max(1, (int) ceil($total / $perPage)));
        $pageStudents = $ordered->slice(($page - 1) * $perPage, $perPage)->values();

        $rows = $this->analytics->studentCategoryBreakdown($pageStudents->pluck('id')->all(), $pageStudents);

        $pager = new LengthAwarePaginator($rows, $total, $perPage, $page, [
            'path' => route('teacher.dashboard'),
            'pageName' => 'score_page',
            'query' => $request->except('score_page'),
        ]);

        return [
            'scoreRows' => $rows,
            'scorePager' => $pager,
            'scoreSection' => $scoreSection,
            'scoreStudent' => $scoreStudent,
            'scoreStudents' => $scoreStudents,
        ];
    }
}
