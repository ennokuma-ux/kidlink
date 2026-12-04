<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityAttendance;
use App\Models\Attendance;
use App\Models\GameScore;
use App\Models\Point;
use App\Models\Student;
use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Eccd\Services\EccdAnalytics;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as SqlBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public const ECCD_DOMAINS = [
        'Gross Motor',
        'Fine Motor',
        'Self-Help',
        'Receptive Language',
        'Expressive Language',
        'Cognitive',
        'Social-Emotional',
    ];

    public const GAME_TYPES = ['letters', 'numbers', 'colors', 'shapes', 'animals'];

    /**
     * Accuracy used by every game-related statistic: correct answers divided
     * by total attempts, where each recorded mistake counts against the
     * result. Equal to score/total when no mistakes have been recorded.
     */
    public const ATTEMPT_ACCURACY_SQL = '100.0 * game_scores.score / NULLIF(CAST(game_scores.total AS BIGINT) + COALESCE(game_scores.mistakes, 0), 0)';

    public const ACCURACY_SQL = 'AVG('.self::ATTEMPT_ACCURACY_SQL.')';

    // Receives the official evaluation data used by existing analytics views.
    public function __construct(private EccdAnalytics $eccd) {}

    // Returns the active-year distribution of the latest official ECCD scores.
    public function eccdBands(?array $studentIds): array
    {
        return $this->eccd->distributions($studentIds);
    }

    // Returns monthly submitted counts and the standard attendance rate.
    public function attendanceRateTrend(?array $studentIds, int $months = 6): array
    {
        $first = Carbon::today()->startOfMonth()->subMonths($months - 1);
        $last = Carbon::today()->startOfMonth()->addMonth();

        $query = Attendance::submitted()->where('date', '>=', $first->toDateString())->where('date', '<', $last->toDateString())
            ->selectRaw('date, status, COUNT(*) as total')
            ->groupBy('date', 'status');
        if ($studentIds !== null) {
            $query->whereIntegerInRaw('student_id', $studentIds);
        }

        $buckets = [];
        foreach ($query->toBase()->get() as $row) {
            $key = Carbon::parse($row->date)->format('Y-m');
            $buckets[$key][$row->status] = ($buckets[$key][$row->status] ?? 0) + (int) $row->total;
        }

        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = Carbon::today()->startOfMonth()->subMonths($i);
            $rows = $buckets[$month->format('Y-m')] ?? [];

            $present = (int) ($rows['Present'] ?? 0);
            $late = (int) ($rows['Late'] ?? 0);
            $absent = (int) ($rows['Absent'] ?? 0);

            $series[] = [
                'month' => $month->format('M Y'),
                'present' => $present,
                'absent' => (int) ($rows['Absent'] ?? 0),
                'late' => (int) ($rows['Late'] ?? 0),
                'excused' => (int) ($rows[AttendanceStatus::Excused->value] ?? 0),
                'rate' => Attendance::rate($present, $late, $absent),
            ];
        }

        return $series;
    }

    // Counts submitted attendance for each day of the current week.
    public function weeklyBreakdown(?array $studentIds): array
    {
        $breakdown = [];
        $weekStart = Carbon::today()->startOfWeek();

        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i);

            $query = Attendance::submitted()->whereDate('date', $date);
            if ($studentIds !== null) {
                $query->whereIntegerInRaw('student_id', $studentIds);
            }

            $rows = $query
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            $breakdown[] = [
                'day' => $date->format('D'),
                'date' => $date->format('Y-m-d'),
                'present' => (int) ($rows['Present'] ?? 0),
                'absent' => (int) ($rows['Absent'] ?? 0),
                'late' => (int) ($rows['Late'] ?? 0),
                'excused' => (int) ($rows[AttendanceStatus::Excused->value] ?? 0),
            ];
        }

        return $breakdown;
    }

    // Groups submitted attendance by day or by week in the selected period.
    public function attendancePeriod(?array $studentIds, string $mode = 'week', mixed $anchorInput = null): array
    {
        $mode = $mode === 'month' ? 'month' : 'week';

        try {
            $anchor = $anchorInput ? Carbon::parse($anchorInput)->startOfDay() : Carbon::today();
        } catch (\Throwable) {
            $anchor = Carbon::today();
        }

        if ($mode === 'week') {
            $start = $anchor->copy()->startOfWeek();
            $end = $start->copy()->addDays(6);
            $prev = $start->copy()->subWeek();
            $next = $start->copy()->addWeek();
            $label = $start->format('M j').' – '.$end->format('M j, Y');
        } else {
            $start = $anchor->copy()->startOfMonth();
            $end = $start->copy()->endOfMonth()->startOfDay();
            $prev = $start->copy()->subMonthNoOverflow();
            $next = $start->copy()->addMonthNoOverflow();
            $label = $start->format('F Y');
        }

        $query = Attendance::submitted()
            ->whereDate('date', '>=', $start->toDateString())
            ->whereDate('date', '<=', $end->toDateString())
            ->selectRaw('date, status, COUNT(*) as total')
            ->groupBy('date', 'status');

        if ($studentIds !== null) {
            $query->whereIntegerInRaw('student_id', $studentIds);
        }

        $byDate = [];
        foreach ($query->get() as $row) {
            $byDate[Carbon::parse($row->date)->toDateString()][$row->status] = (int) $row->total;
        }

        // Totals the grouped attendance rows within the supplied dates.
        $sum = function (Carbon $from, Carbon $to) use ($byDate): array {
            $totals = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0];
            for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
                $counts = $byDate[$d->toDateString()] ?? [];
                $totals['present'] += $counts['Present'] ?? 0;
                $totals['absent'] += $counts['Absent'] ?? 0;
                $totals['late'] += $counts['Late'] ?? 0;
                $totals['excused'] += $counts[AttendanceStatus::Excused->value] ?? 0;
            }

            return $totals;
        };

        $rows = [];
        if ($mode === 'week') {
            for ($i = 0; $i < 7; $i++) {
                $day = $start->copy()->addDays($i);
                $rows[] = ['day' => $day->format('D'), 'date' => $day->toDateString(), 'end' => $day->toDateString()] + $sum($day, $day);
            }
        } else {
            for ($cursor = $start->copy()->startOfWeek(); $cursor->lte($end); $cursor->addWeek()) {
                $from = $cursor->lt($start) ? $start->copy() : $cursor->copy();
                $to = $cursor->copy()->addDays(6);
                $to = $to->gt($end) ? $end->copy() : $to;

                $rows[] = [
                    'day' => $from->isSameDay($to) ? $from->format('M j') : $from->format('M j').'–'.$to->format('j'),
                    'date' => $from->toDateString(),
                    'end' => $to->toDateString(),
                ] + $sum($from, $to);
            }
        }

        return [
            'mode' => $mode,
            'anchor' => $start->toDateString(),
            'label' => $label,
            'rows' => $rows,
            'prev' => $prev->toDateString(),
            'next' => $next->toDateString(),
            'isCurrent' => Carbon::today()->between($start, $end),
        ];
    }

    /**
     * Cohort mean percentage per game type, plus attempts and best level.
     */
    public function gamePerformance(?array $studentIds): array
    {
        if (empty($studentIds)) {
            return collect(self::GAME_TYPES)->mapWithKeys(fn($g) => [$g => null])->all();
        }

        $rows = GameScore::whereIn('student_id', $studentIds)
            ->selectRaw('game_type, COUNT(*) as attempts, ' . self::ACCURACY_SQL . ' as avg_pct, MAX(level) as best_level')
            ->groupBy('game_type')
            ->get()
            ->keyBy('game_type');

        $performance = [];
        foreach (self::GAME_TYPES as $game) {
            $row = $rows->get($game);
            $performance[$game] = $row ? [
                'attempts' => (int) $row->attempts,
                'avg_pct' => (int) round((float) $row->avg_pct),
                'best_level' => (int) $row->best_level,
            ] : null;
        }

        return $performance;
    }

    /**
     * Short codes for the ECCD domains, so a table can give every domain its own
     * column without the headings turning into a wall of text.
 */
public const ECCD_DOMAIN_SHORT = [
        'Gross Motor' => 'GM',
        'Fine Motor' => 'FM',
        'Self-Help' => 'SH',
        'Receptive Language' => 'RL',
        'Expressive Language' => 'EL',
        'Cognitive' => 'CG',
        'Social-Emotional' => 'SE',
    ];

    // Reads the latest official scaled and standard scores for each listed child.
    public function domainMasteryByStudent(array $studentIds, ?Collection $students = null): array
    {
        if ($studentIds === []) {
            return [];
        }

        $students ??= Student::whereIn('id', $studentIds)->orderBy('first_name')->orderBy('id')->get();
        $scaled = $this->eccd->scores($studentIds)->get(['evaluations.student_id', 'domains.name', 'scores.scaled'])
            ->groupBy('student_id');
        $standard = $this->eccd->latest($studentIds)->pluck('standard_score', 'student_id');

        $results = [];
        foreach ($students as $student) {
            $scores = $scaled->get($student->id, collect())->pluck('scaled', 'name')->all();
            $results[] = [
                'student_id' => $student->id,
                'name' => $student->name,
                'scores' => $scores + array_fill_keys(self::ECCD_DOMAINS, null),
                'overall' => $standard->get($student->id),
            ];
        }

        return $results;
    }

    /**
     * Lifetime points earned per student, both in total and split by game type.
     *
     * Sums `points_earned` rather than `total_points`: the latter is a running
     * balance per game type written by Point::awardPoints, so adding it up would
     * count every earlier award again.
     */
    public function pointsByStudent(array $studentIds, ?Collection $students = null): array
    {
        if (empty($studentIds)) {
            return [];
        }

        $rows = Point::whereIn('student_id', $studentIds)
            ->selectRaw('student_id, game_type, SUM(points_earned) as points, COUNT(*) as awards')
            ->groupBy('student_id', 'game_type')
            ->get()
            ->groupBy('student_id');

        $points = [];
        $students ??= Student::whereIn('id', $studentIds)->orderBy('first_name')->get();
        foreach ($students as $student) {
            $byGame = $rows->get($student->id, collect())->keyBy('game_type');
            $scores = [];

            foreach (self::GAME_TYPES as $game) {
                $row = $byGame->get($game);
                $scores[$game] = $row ? (int) $row->points : null;
            }

            $points[] = [
                'student_id' => $student->id,
                'name' => $student->name,
                'scores' => $scores,
                'total' => (int) $byGame->sum('points'),
                'awards' => (int) $byGame->sum('awards'),
            ];
        }

        return $points;
    }

    /**
     * One row per student holding a separate score for every game type and every
     * ECCD domain, plus the section they belong to, so a table can show the
     * categories as their own columns instead of one blended average.
     */
    public function studentCategoryBreakdown(array $studentIds, ?Collection $students = null): array
    {
        if (empty($studentIds)) {
            return [];
        }

        // Callers that already hold the students (the dashboard pages through
        // them) pass them in, in the order they want the rows. Otherwise load
        // them once here instead of once per sub-query.
        $students ??= Student::whereIn('id', $studentIds)->orderBy('first_name')->get();
        $classes = $students->pluck('class_name', 'id');

        $domains = collect($this->domainMasteryByStudent($studentIds, $students))->keyBy('student_id');
        $points = collect($this->pointsByStudent($studentIds, $students))->keyBy('student_id');

        $rows = [];
        foreach ($this->gameMasteryByStudent($studentIds, $students) as $gameRow) {
            $domainRow = $domains->get($gameRow['student_id'], ['scores' => [], 'overall' => null, 'assessed' => 0]);
            $pointRow = $points->get($gameRow['student_id'], ['scores' => [], 'total' => 0, 'awards' => 0]);

            $rows[] = [
                'student_id' => $gameRow['student_id'],
                'name' => $gameRow['name'],
                'class_name' => $classes->get($gameRow['student_id']),
                'games' => $gameRow['scores'],
                'domains' => $domainRow['scores'],
                'game_overall' => $gameRow['overall'],
                'domain_overall' => $domainRow['overall'],
                'attempts' => $gameRow['attempts'],
                'points' => $pointRow['scores'],
                'total_points' => $pointRow['total'],
                'awards' => $pointRow['awards'],
            ];
        }

        return $rows;
    }

    // Rolls up category scores by stored section key.
    public function sectionScoreBreakdown(array $studentIds): array
    {
        $rows = $this->studentCategoryBreakdown($studentIds);

        if ($rows === []) {
            return [];
        }

        $legend = $this->sectionLegend(
            Student::whereIn('id', collect($rows)->pluck('student_id'))
                ->get(['class_name'])
        );

        $buckets = [];
        foreach ($rows as $row) {
            $label = $row['class_name'] ?: Student::UNASSIGNED_SECTION;
            $buckets[$label] ??= ['games' => [], 'domains' => [], 'points' => []];

            foreach ($row['games'] as $game => $pct) {
                if ($pct !== null) {
                    $buckets[$label]['games'][] = $pct;
                }
            }
            foreach ($row['domains'] as $domain => $pct) {
                if ($pct !== null) {
                    $buckets[$label]['domains'][] = $pct;
                }
            }
            if ($row['total_points'] > 0) {
                $buckets[$label]['points'][] = $row['total_points'];
            }
        }

        $average = fn (array $values) => $values ? (int) round(array_sum($values) / count($values)) : null;

        return collect($legend)
            ->map(function (array $entry) use ($buckets, $average) {
                $bucket = $buckets[$entry['label']] ?? ['games' => [], 'domains' => [], 'points' => []];

                return [
                    'label' => $entry['label'],
                    'color' => $entry['color'],
                    'students' => $entry['total'],
                    'game_pct' => $average($bucket['games']),
                    'domain_pct' => $average($bucket['domains']),
                    'avg_points' => $average($bucket['points']),
                    'total_points' => (int) array_sum($bucket['points']),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Per-student mean percentage for each game type.
     */
    public function gameMasteryByStudent(array $studentIds, ?Collection $students = null): array
    {
        if (empty($studentIds)) {
            return [];
        }

        $students ??= Student::whereIn('id', $studentIds)->orderBy('first_name')->get();

        $rows = GameScore::whereIn('student_id', $studentIds)
            ->selectRaw('student_id, game_type, ' . self::ACCURACY_SQL . ' as avg_pct, COUNT(*) as attempts')
            ->groupBy('student_id', 'game_type')
            ->get()
            ->groupBy('student_id');

        $mastery = [];
        foreach ($students as $student) {
            $byGame = $rows->get($student->id, collect())->keyBy('game_type');
            $scores = [];

            foreach (self::GAME_TYPES as $game) {
                $row = $byGame->get($game);
                $scores[$game] = $row ? (int) round((float) $row->avg_pct) : null;
            }

            $played = array_filter($scores, fn($v) => $v !== null);
            $mastery[] = [
                'student_id' => $student->id,
                'name' => $student->name,
                'scores' => $scores,
                'overall' => $played ? (int) round(array_sum($played) / count($played)) : 0,
                'attempts' => (int) $byGame->sum('attempts'),
            ];
        }

        return $mastery;
    }


    // Summarizes official domain scores and display bands for game and activity accuracy.
    public function topicStandings(array $studentIds, int $maxNames = 4, ?array $bases = null): array
    {
        if (empty($studentIds)) {
            return [];
        }

        $names = Student::whereIn('id', $studentIds)->get(['id', 'first_name', 'last_name'])
            // Indexes the display names from a single cohort query.
            ->mapWithKeys(fn($s) => [$s->id => $s->name]);

        $byBasis = $this->topicRows($studentIds, $bases);

        $standings = [];

        foreach ($byBasis as $basis => $group) {
            $items = [];

            foreach ($group['rows']->groupBy('topic') as $topic => $rows) {
                $people = $rows->whereNotNull('pct')
                    // Normalizes the displayed score and student identity.
                    ->map(fn($r) => [
                        'id' => (int) $r->student_id,
                        'name' => $names[$r->student_id] ?? 'Unknown',
                        'pct' => (int) round((float) $r->pct),
                    ])
                    ->sortBy([['pct', 'desc'], ['id', 'asc']])
                    ->values();

                if ($people->isEmpty()) {
                    continue;
                }

                $items[] = [
                    'topic' => $topic,
                    'basis' => $basis,
                    'participants' => $people->count(),
                    'avg' => (int) round($people->avg('pct')),
                    'exceeding' => $basis === 'Domain' ? [] : $people
                        // Selects the configured higher game accuracy band.
                        ->filter(fn($p) => $p['pct'] >= config('kidlink.analytics.game_accuracy.exceeding'))
                        ->take($maxNames)
                        ->values()
                        ->all(),
                    'struggling' => $basis === 'Domain' ? [] : $people
                        // Selects the configured lower game accuracy band.
                        ->filter(fn($p) => $p['pct'] < config('kidlink.analytics.game_accuracy.struggling'))
                        ->sortBy('pct')
                        ->take($maxNames)
                        ->values()
                        ->all(),
                    '_order' => $group['order'][$topic] ?? PHP_INT_MAX,
                ];
            }

            usort($items, $group['order'] === null
                // Orders activity categories by average score.
                ? fn($a, $b) => $b['avg'] <=> $a['avg']
                // Preserves the configured game and official domain ordering.
                : fn($a, $b) => $a['_order'] <=> $b['_order']);

            $standings = array_merge($standings, $items);
        }

        return $standings;
    }

    // Shares measured scores and topic order between standings and leaderboards.
    private function topicRows(array $studentIds, ?array $bases = null): array
    {
        $bases ??= ['Game', 'Domain', 'Activity'];
        $idsKey = md5(implode(',', $studentIds));

        $loaders = [
            // Reads average accuracy per game topic and child.
            'Game' => fn () => [
                'order' => array_flip(self::GAME_TYPES),
                'rows' => GameScore::whereIn('student_id', $studentIds)
                    ->selectRaw('student_id, game_type as topic, ' . self::ACCURACY_SQL . ' as pct')
                    ->groupBy('student_id', 'game_type')
                    ->toBase()
                    ->get(),
            ],
            // Reads domain standings from the latest finalized scaled scores.
            'Domain' => fn (): array => [
                'order' => array_flip(self::ECCD_DOMAINS),
                'rows' => $this->eccd->scores($studentIds)
                    ->selectRaw('evaluations.student_id, domains.name as topic, scores.scaled as pct')
                    ->get(),
            ],
            // Reads average scores per activity type and child.
            'Activity' => fn () => [
                'order' => null,
                'rows' => ActivityAttendance::whereIn('student_id', $studentIds)
                    ->join('activities', 'activity_attendance.activity_id', '=', 'activities.id')
                    ->selectRaw('activity_attendance.student_id, activities.type as topic, AVG(activity_attendance.score) as pct')
                    ->groupBy('activity_attendance.student_id', 'activities.type')
                    ->toBase()
                    ->get(),
            ],
        ];

        $byBasis = [];
        foreach ($loaders as $basis => $load) {
            if (! in_array($basis, $bases, true)) {
                continue;
            }

            $byBasis[$basis] = $this->topicRowsCache[$idsKey][$basis] ??= $load();
        }

        return $byBasis;
    }

    /** @var array<string, array<string, array>> per-request memo for topicRows() */
    private array $topicRowsCache = [];

    /**
     * A full ranking for every topic (each game, each ECCD domain, each
     * activity type), best first. The page works out the displayed rank itself
     * so it can follow its filters.
     *
     * @param  array<int, ?string>  $sectionByStudent  student id => section
     * @return list<array{key: string, topic: string, basis: string, rows: list<array{id:int,name:string,pct:int,section:string}>}>
     */
    public function topicLeaderboards(array $studentIds, array $sectionByStudent = []): array
    {
        if (empty($studentIds)) {
            return [];
        }

        $names = Student::whereIn('id', $studentIds)->get(['id', 'first_name', 'last_name'])
            ->mapWithKeys(fn ($s) => [$s->id => $s->name]);

        $boards = [];

        foreach ($this->topicRows($studentIds) as $basis => $group) {
            $items = [];

            foreach ($group['rows']->groupBy('topic') as $topic => $rows) {
                $people = $rows
                    ->filter(fn ($r) => $r->pct !== null)
                    ->map(fn ($r) => [
                        'id' => (int) $r->student_id,
                        'name' => $names[$r->student_id] ?? 'Unknown',
                        'pct' => (int) round((float) $r->pct),
                        'section' => (string) ($sectionByStudent[$r->student_id] ?? ''),
                    ])
                    ->sortBy([['pct', 'desc'], ['name', 'asc']])
                    ->values();

                if ($people->isEmpty()) {
                    continue;
                }

                $items[] = [
                    'key' => strtolower($basis) . ':' . $topic,
                    'topic' => (string) $topic,
                    'basis' => $basis,
                    'rows' => $people->all(),
                    'order' => is_array($group['order']) ? ($group['order'][$topic] ?? PHP_INT_MAX) : PHP_INT_MAX,
                ];
            }

            usort($items, fn ($a, $b) => $a['order'] <=> $b['order'] ?: strcmp($a['topic'], $b['topic']));

            foreach ($items as $item) {
                unset($item['order']);
                $boards[] = $item;
            }
        }

        return $boards;
    }

    /**
     * Weekly volume of completed game levels, to show engagement trend.
     */
    public function gamePlayTrend(?array $studentIds, int $weeks = 8): array
    {
        $start = Carbon::today()->startOfWeek()->subWeeks($weeks - 1);
        $trend = [];

        $query = GameScore::where('created_at', '>=', $start);
        if ($studentIds !== null) {
            $query->whereIn('student_id', $studentIds);
        }

        // Bucketed in PHP rather than with DATE_TRUNC, which only exists on
        // some drivers. Same mean of per-row percentages as ACCURACY_SQL:
        // rows whose possible total is zero still count as a play but are
        // left out of the average.
        $buckets = [];

        foreach ($query->select(['created_at', 'score', 'total', 'mistakes'])->cursor() as $row) {
            $key = Carbon::parse($row->created_at)->startOfWeek()->format('Y-m-d');

            $buckets[$key] ??= ['plays' => 0, 'sum_pct' => 0.0, 'counted' => 0];
            $buckets[$key]['plays']++;

            $possible = (float) $row->total + (float) ($row->mistakes ?? 0);
            if ($possible > 0) {
                $buckets[$key]['sum_pct'] += 100.0 * (float) $row->score / $possible;
                $buckets[$key]['counted']++;
            }
        }

        for ($i = 0; $i < $weeks; $i++) {
            $week = $start->copy()->addWeeks($i);
            $bucket = $buckets[$week->format('Y-m-d')] ?? null;

            $trend[] = [
                'week' => $week->format('j M'),
                'plays' => (int) ($bucket['plays'] ?? 0),
                'avg_pct' => $bucket && $bucket['counted'] > 0
                    ? (int) round($bucket['sum_pct'] / $bucket['counted'])
                    : 0,
            ];
        }

        return $trend;
    }

    // Summarizes game activity, points, and submitted attendance for a cohort.
    public function summary(?array $studentIds): array
    {
        $summary = [
            'students' => 0,
            'active_students' => 0,
            'games_played' => 0,
            'avg_game_pct' => 0,
            'attendance_rate' => 0,
            'absences' => 0,
            'late_count' => 0,
            'points_awarded' => 0,
        ];

        $studentQuery = Student::query();
        if ($studentIds !== null) {
            $studentQuery->whereIn('id', $studentIds);
        }

        $summary['students'] = (clone $studentQuery)->count();
        $summary['active_students'] = (clone $studentQuery)->whereRaw('is_active = true')->count();

        $scoreQuery = GameScore::query();
        $pointQuery = Point::query();
        $attendanceQuery = Attendance::submitted();

        if ($studentIds !== null) {
            $scoreQuery->whereIntegerInRaw('student_id', $studentIds);
            $pointQuery->whereIntegerInRaw('student_id', $studentIds);
            $attendanceQuery->whereIntegerInRaw('student_id', $studentIds);
        }

        $summary['games_played'] = (clone $scoreQuery)->count();
        $summary['avg_game_pct'] = (int) round((float) $scoreQuery->avg('percentage'));
        $summary['points_awarded'] = (int) (clone $pointQuery)->sum('points_earned');

        $attendance = $attendanceQuery
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $present = (int) ($attendance['Present'] ?? 0);
        $summary['absences'] = (int) ($attendance['Absent'] ?? 0);
        $summary['late_count'] = (int) ($attendance['Late'] ?? 0);
        $summary['attendance_rate'] = Attendance::rate($present, $summary['late_count'], $summary['absences']);

        return $summary;
    }

    // Totals activity across the center, including published ECCD assessments.
    public function systemSummary(): array
    {
        return [
            'total_users' => User::count(),
            'teachers' => User::where('role', 'teacher')->count(),
            'parents' => User::where('role', 'parent')->count(),
            'students' => User::where('role', 'student')->count(),
            'admins' => User::where('role', 'super_admin')->count(),
            'inactive_users' => User::whereRaw('is_active = false')->count(),
            'students_enrolled' => Student::count(),
            'teachers_with_students' => Student::whereNotNull('teacher_id')->distinct()->count('teacher_id'),
            'unassigned_students' => Student::whereNull('teacher_id')->count(),
            'unlinked_students' => Student::whereDoesntHave('parents')->count(),
            'teachers_unlinked' => Student::whereNull('teacher_id')->orWhereNull('parent_id')->count(),
            'game_levels_played' => GameScore::count(),
            'attendance_records' => Attendance::submitted()->count(),
            'eccd_assessments' => $this->eccd->count(),
            'activities' => Activity::count(),
            'activity_participations' => ActivityAttendance::count(),
            'points_awarded' => (int) Point::sum('points_earned'),
        ];
    }

    /**
     * Monthly account sign-ups per role.
     */
    public function roleGrowthTrend(int $months = 6): array
    {
        $series = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = Carbon::today()->startOfMonth()->subMonths($i);

            $rows = User::whereBetween('created_at', [$month, $month->copy()->endOfMonth()])
                ->selectRaw('role, COUNT(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role');

            $series[] = [
                'month' => $month->format('M Y'),
                'teachers' => (int) ($rows['teacher'] ?? 0),
                'parents' => (int) ($rows['parent'] ?? 0),
                'students' => (int) ($rows['student'] ?? 0),
            ];
        }

        return $series;
    }

    // Reports each CDW's caseload, game accuracy, and mean official standard score.
    public function teacherWorkload(): LengthAwarePaginator
    {
        $scores = GameScore::query()
            ->join('students', 'game_scores.student_id', '=', 'students.id')
            ->whereNotNull('students.teacher_id')
            ->selectRaw('students.teacher_id, COUNT(*) AS plays, '.self::ACCURACY_SQL.' AS avg_pct')
            ->groupBy('students.teacher_id');

        $eccd = $this->eccd->latest()
            ->join('students', 'evaluations.student_id', '=', 'students.id')
            ->whereNotNull('students.teacher_id')
            ->selectRaw('students.teacher_id, ROUND(AVG(evaluations.standard_score)) AS eccd_score')
            ->groupBy('students.teacher_id');

        return User::activeChildDevelopmentWorkers()
            ->select('users.id', 'users.first_name', 'users.last_name', 'scores.plays', 'eccd.eccd_score')
            ->selectRaw('COALESCE(ROUND(scores.avg_pct), 0) AS avg_pct')
            ->withCount([
                'teacherStudents as student_total',
                'teacherStudents as active_student_total' =>
                    // Counts only active children in the active caseload column.
                    fn (Builder $children) => $children->where('students.is_active', true),
            ])
            ->leftJoinSub($scores, 'scores', 'scores.teacher_id', '=', 'users.id')
            ->leftJoinSub($eccd, 'eccd', 'eccd.teacher_id', '=', 'users.id')
            ->orderByDesc('avg_pct')->orderBy('users.first_name')->orderBy('users.id')
            ->paginate(config('kidlink.analytics.caseload_page_size'), ['*'], 'caseload_page')->withQueryString()
            ->through(
                // Formats the ranked worker's counts and scores for the caseload table.
                fn (User $teacher): array => [
                    'teacher_id' => $teacher->id,
                    'name' => $teacher->full_name,
                    'students' => (int) $teacher->student_total,
                    'active_students' => (int) $teacher->active_student_total,
                    'plays' => (int) $teacher->plays,
                    'avg_pct' => (int) $teacher->avg_pct,
                    'eccd_score' => $teacher->eccd_score === null ? null : (int) $teacher->eccd_score,
                ]
            );
    }

    // Pages the top performing children in the selected sort order.
    public function topStudents(?array $studentIds = null, string $sort = 'performance', ?int $page = null): LengthAwarePaginator
    {
        return $this->studentRanking($studentIds, $sort, 'desc', 'top_page', $page);
    }

    // Pages the children with the lowest performance in the selected sort order.
    public function studentsNeedingSupport(?array $studentIds = null, string $sort = 'performance'): LengthAwarePaginator
    {
        return $this->studentRanking($studentIds, $sort, 'asc', 'support_page');
    }

    // Applies the selected SQL order to ranked children before slicing the page.
    private function studentRanking(?array $studentIds, string $sort, string $direction, string $pageName, ?int $page = null): LengthAwarePaginator
    {
        $query = Student::query()->joinSub($this->rankingScores($studentIds), 'scores', 'scores.student_id', '=', 'students.id')
            ->select('students.*', 'scores.avg_pct', 'scores.plays', 'scores.best_level');
        if ($sort === 'section') {
            $this->orderStudentSections($query);
        } elseif ($sort === 'name') {
            $query->orderByRaw("LOWER(COALESCE(students.full_name, students.first_name || ' ' || students.last_name))");
        }

        return $query->with('teacher:id,first_name,last_name')
            ->orderBy('scores.avg_pct', $direction)->orderBy('students.id')
            ->paginate(config('kidlink.analytics.ranking_page_size'), ['*'], $pageName, $page)->withQueryString()
            ->through(
                // Formats the game ranking and child details for the view.
                fn (Student $child): array => [
                    'student_id' => $child->id,
                    'name' => $child->name,
                    'class_name' => $child->class_name,
                    'teacher' => $child->teacher?->full_name,
                    'avg_pct' => (int) round((float) $child->avg_pct),
                    'plays' => (int) $child->plays,
                    'best_level' => (int) $child->best_level,
                ]
            );
    }

    // Aggregates recorded game accuracy for each child in the ranking cohort.
    private function rankingScores(?array $studentIds): SqlBuilder
    {
        $query = GameScore::query()->selectRaw('student_id, '.self::ACCURACY_SQL.' AS avg_pct, COUNT(*) AS plays, MAX(level) AS best_level')
            ->groupBy('student_id')->havingRaw(self::ACCURACY_SQL.' IS NOT NULL');

        return ($studentIds === null ? $query : $query->whereIntegerInRaw('student_id', $studentIds))->toBase();
    }

    // Finds the lowest accuracy for the narrative regardless of the table's sort or page.
    public function lowestStudentAccuracy(?array $studentIds): ?int
    {
        $lowest = DB::query()->fromSub($this->rankingScores($studentIds), 'scores')->min('avg_pct');

        return $lowest === null ? null : (int) round((float) $lowest);
    }

    // Adds category scores and points only for the children displayed in the ranking tables.
    public function attachRankingScores(LengthAwarePaginator ...$pages): void
    {
        $ids = collect($pages)->flatMap(
            // Extracts the child IDs on each ranking page.
            fn (LengthAwarePaginator $page) => $page->pluck('student_id')
        )->unique()->values()->all();
        $scores = collect($this->studentCategoryBreakdown($ids))->keyBy('student_id');

        foreach ($pages as $page) {
            $page->through(
                // Adds scores to the existing row without changing its rank.
                fn (array $row): array => $row + ($scores->get($row['student_id']) ?? ['games' => [], 'total_points' => 0])
            );
        }
    }

    /**
     * Game popularity across every student in the system.
     */
    public function globalGamePopularity(?array $studentIds = null): array
    {
        $query = GameScore::selectRaw('game_type, COUNT(*) as plays, COUNT(DISTINCT student_id) as students, ' . self::ACCURACY_SQL . ' as avg_pct')
            ->groupBy('game_type');

        if ($studentIds !== null) {
            $query->whereIn('student_id', $studentIds);
        }

        $rows = $query->get()->keyBy('game_type');

        $popularity = [];
        foreach (self::GAME_TYPES as $game) {
            $row = $rows->get($game);
            $popularity[$game] = $row ? [
                'plays' => (int) $row->plays,
                'students' => (int) $row->students,
                'avg_pct' => (int) round((float) $row->avg_pct),
            ] : [
                'plays' => 0,
                'students' => 0,
                'avg_pct' => 0,
            ];
        }

        return $popularity;
    }

    /**
     * Average age of enrolled students.
     */
    public function averageAge(?array $studentIds = null): float
    {
        $query = Student::whereNotNull('date_of_birth');

        if ($studentIds !== null) {
            $query->whereIn('id', $studentIds);
        }

        $students = $query->get(['date_of_birth']);

        if ($students->isEmpty()) {
            return 0.0;
        }

        return round($students->avg(fn($s) => Carbon::parse($s->date_of_birth)->age), 1);
    }

    /**
     * Students grouped by the class they are enrolled in, each with its own
     * colour so the same section reads the same everywhere.
     */
    public function classDistribution(?array $studentIds = null): array
    {
        $query = Student::selectRaw('class_name, COUNT(*) as total')
            ->groupBy('class_name')
            ->orderByDesc('total');

        if ($studentIds !== null) {
            $query->whereIn('id', $studentIds);
        }

        return $query->get()
            ->map(fn($row) => [
                'class_name' => Student::sectionLabel($row->class_name),
                'color' => Student::colorForSection($row->class_name),
                'total' => (int) $row->total,
            ])
            ->values()
            ->all();
    }

    // Applies the configured display bands to game accuracy.
    public function describe(float $pct): string
    {
        foreach (config('kidlink.analytics.game_accuracy.labels') as $minimum => $label) {
            if ($pct >= $minimum) {
                return __('analytics.describe_'.$label);
            }
        }

        return __('analytics.describe_critical');
    }

    // Lists occupied sections in configured age-group order, retaining legacy labels.
    public function availableSections(Collection $students): array
    {
        $present = $students->pluck('class_name')->filter()->unique()->values();

        return collect(array_keys(\App\Support\SectionPlacement::ranges()))
            ->merge($present->reject(fn ($name) => in_array($name, array_keys(\App\Support\SectionPlacement::ranges()), true)))
            ->filter(fn ($name) => $present->contains($name))
            ->values()
            ->all();
    }

    // Counts children by stored section key in canonical order.
    public function sectionLegend(Collection $students): array
    {
        $counts = $students
            // Uses the unassigned label when the child has no stored section.
            ->groupBy(fn (Student $student) => $student->class_name ?: Student::UNASSIGNED_SECTION)
            ->map->count();

        return $this->sectionLegendFromCounts($counts);
    }

    // Gives SQL section totals the same order and colors as roster legends.
    public function sectionLegendFromCounts(Collection $counts): array
    {
        $labels = collect(array_keys(\App\Support\SectionPlacement::ranges()))
            ->merge($counts->keys())
            ->reject(
                // Moves the unassigned label to the end of the legend.
                fn ($label) => $label === Student::UNASSIGNED_SECTION
            )
            ->push(Student::UNASSIGNED_SECTION)
            ->filter(
                // Omits configured sections with no students.
                fn ($label) => $counts->has($label)
            )
            ->unique()
            ->values();

        return $labels
            // Formats the section count with its shared theme color.
            ->map(fn (string $label) => [
                'label' => $label,
                'color' => Student::colorForSection($label === Student::UNASSIGNED_SECTION ? null : $label),
                'total' => (int) $counts->get($label, 0),
            ])
            ->all();
    }

    // Sorts configured age groups first and unassigned children last.
    private function sectionSortKey(?string $section): array
    {
        $groups = array_keys(\App\Support\SectionPlacement::ranges());
        $index = array_search($section, $groups, true);

        return [
            $index === false ? count($groups) : $index,
            Student::sectionLabel($section),
        ];
    }

    /**
     * Orders students the same way the dashboard orders its rows: by section
     * (canonical order, unassigned last) or by name. "performance" keeps the
     * name order the queries use. Done on students, before any scores are
     * loaded, so a page of rows only ever needs that page's data.
     */
    public function orderStudents(Collection $students, string $sort): Collection
    {
        $byName = $students->sortBy(fn (Student $s) => mb_strtolower($s->first_name.' '.$s->last_name))->values();

        if ($sort === 'section') {
            // sortBy is stable, so each section keeps its name order.
            return $byName->sortBy(fn (Student $s) => $this->sectionSortKey($s->class_name))->values();
        }

        return $byName;
    }

    // Orders a paginated child query consistently with the analytics sort options.
    public function orderStudentQuery(Builder $students, string $sort): Builder
    {
        if ($sort === 'section') {
            $this->orderStudentSections($students);
        }

        return $students->orderByRaw('LOWER(students.first_name)')->orderByRaw('LOWER(students.last_name)')->orderBy('students.id');
    }

    // Orders canonical age groups first and unassigned children last in SQL.
    private function orderStudentSections(Builder $students): void
    {
        $groups = array_keys(\App\Support\SectionPlacement::ranges());
        $cases = [];
        foreach ($groups as $index => $group) {
            $cases[] = 'WHEN ? THEN '.(int) $index;
        }
        $students->orderByRaw('CASE students.class_name '.implode(' ', $cases).' ELSE '.count($groups).' END', $groups)
            ->orderByRaw("CASE WHEN students.class_name IS NULL OR students.class_name = '' THEN 1 ELSE 0 END")
            ->orderByRaw('LOWER(students.class_name)');
    }

    // Pages the attendance roster in SQL and summarizes only the visible children.
    public function attendancePage(\Illuminate\Database\Eloquent\Builder $students, string $sort): \Illuminate\Pagination\LengthAwarePaginator
    {
        $months = config('kidlink.records.attendance_chart_months');
        if ($sort === 'performance') {
            $marks = Attendance::submitted()->whereColumn('student_id', 'students.id')
                ->where('date', '>=', today()->startOfMonth()->subMonths($months - 1)->toDateString())
                ->where('date', '<', today()->startOfMonth()->addMonth()->toDateString())
                ->selectRaw('CASE WHEN COUNT(*) = 0 THEN NULL ELSE COALESCE(ROUND(
                    100.0 * SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END)
                    / NULLIF(SUM(CASE WHEN status IN (?, ?, ?) THEN 1 ELSE 0 END), 0)
                ), 0) END', ['Present', 'Late', 'Present', 'Late', 'Absent'])->toBase();
            $students->orderByRaw('('.$marks->toSql().') ASC NULLS LAST', $marks->getBindings())->orderBy('students.id');
        } else {
            $this->orderStudentQuery($students, $sort);
        }

        $page = $students->paginate(\App\Modules\Profiling\CdwRecordFilters::pageSize(), ['students.*'], 'att_page')->withQueryString();

        return $page->setCollection(collect($this->attendanceByStudent($page->getCollection(), $months)));
    }

    // Reports submitted attendance counts and rates for the supplied children.
    public function attendanceByStudent(Collection $students, int $months = 6): array
    {
        if ($students->isEmpty()) {
            return [];
        }

        $from = Carbon::today()->startOfMonth()->subMonths($months - 1);

        $byStudent = Attendance::submitted()->whereIn('student_id', $students->pluck('id'))
            ->where('date', '>=', $from->toDateString())->where('date', '<', Carbon::today()->startOfMonth()->addMonth()->toDateString())
            ->selectRaw('student_id, status, COUNT(*) as total, MAX(date) as last_date')
            ->groupBy('student_id', 'status')
            ->toBase()
            ->get()
            ->groupBy('student_id');

        $rows = [];
        foreach ($students as $student) {
            $counts = $byStudent->get($student->id, collect())->keyBy('status');
            $present = (int) ($counts->get('Present')->total ?? 0);
            $late = (int) ($counts->get('Late')->total ?? 0);
            $absent = (int) ($counts->get('Absent')->total ?? 0);
            $excused = (int) ($counts->get('Excused')->total ?? 0);
            $recorded = $present + $late + $absent + $excused;
            $lastAbsent = $counts->get('Absent')->last_date ?? null;

            $rows[] = [
                'student_id' => $student->id,
                'name' => $student->name,
                'class_name' => $student->class_name,
                'present' => $present,
                'late' => $late,
                'absent' => $absent,
                'excused' => $excused,
                'recorded' => $recorded,
                'rate' => $recorded > 0 ? Attendance::rate($present, $late, $absent) : null,
                'last_absent' => $lastAbsent ? Carbon::parse($lastAbsent)->format('M j') : null,
            ];
        }

        return $rows;
    }
}
