<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\ActivityAttendance;
use App\Models\Attendance;
use App\Models\GameScore;
use App\Games\GameCatalog;
use App\Modules\Analytics\Services\ChartNarrator;
use App\Modules\Eccd\Services\EccdAnalytics;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // Shows the linked child's dashboard with finalized ECCD progress.
    public function index(Request $request, EccdAnalytics $eccd, ChartNarrator $narrator): View
    {
        $user = auth()->user();
        $children = $user->activeChildren()->load('currentEnrollment.section');

        if ($children->isEmpty()) {
            return view('parent.dashboard', [
                'children' => $children,
                'child' => null,
                'avgScore' => 0,
                'overallAvg' => 0,
                'attendanceRate' => 0,
                'absentCount' => 0,
                'lateCount' => 0,
                'standardScore' => null,
                'scoredActivities' => 0,
                'scoreTrend' => collect(),
                'gamePerformance' => collect(),
                'areaScores' => collect(),
                'eccdBands' => [],
                'attendanceTrend' => collect(),
                'totalPlays' => 0,
                'bestArea' => 'N/A',
                'needsAttentionArea' => 'N/A',
                'insights' => [],
            ]);
        }

        $selectedChildId = $request->query('child_id');
        $child = $children->where('id', $selectedChildId)->first() ?? $children->first();

        $studentId = $child->id;

        $activityStats = ActivityAttendance::where('student_id', $studentId)
            ->selectRaw('AVG(score) as avg_score, COUNT(score) as scored')
            ->first();
        $overallAvg = (float) ($activityStats->avg_score ?? 0);
        $avgScore = $activityStats->avg_score === null ? 0 : $overallAvg;
        $scoredActivities = (int) ($activityStats->scored ?? 0);

        $attendanceCounts = Attendance::submitted()->where('student_id', $studentId)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $totalAttendance = (int) $attendanceCounts->sum();
        $presentCount = (int) ($attendanceCounts['Present'] ?? 0);
        $absentCount = (int) ($attendanceCounts['Absent'] ?? 0);
        $lateCount = (int) ($attendanceCounts['Late'] ?? 0);
        $attendanceRate = Attendance::rate($presentCount, $lateCount, $absentCount);

        $scoreTrend = GameScore::where('student_id', $studentId)
            ->selectRaw('DATE(created_at) as date, '.AnalyticsService::ACCURACY_SQL.' as avg_score, COUNT(*) as plays')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $gamePerformance = GameScore::where('student_id', $studentId)
            ->selectRaw('game_type, COUNT(*) as plays, '.AnalyticsService::ACCURACY_SQL.' as avg_pct')
            ->groupBy('game_type')
            ->orderByDesc('plays')
            ->get();

        $totalPlays = (int) $gamePerformance->sum('plays');

        $areaScores = ActivityAttendance::where('student_id', $studentId)
            ->join('activities', 'activity_attendance.activity_id', '=', 'activities.id')
            ->selectRaw('activities.type, AVG(activity_attendance.score) as avg_score')
            ->groupBy('activities.type')
            ->orderByDesc('avg_score')
            ->pluck('avg_score', 'type');

        $standardScore = $eccd->latest([$studentId])->value('standard_score');
        $eccdBands = $eccd->distributions([$studentId]);

        $weekStart = Carbon::today()->startOfWeek()->subWeeks(7);
        $buckets = [];
        foreach (Attendance::submitted()->where('student_id', $studentId)
            ->where('date', '>=', $weekStart->toDateString())
            ->selectRaw('date, status, count(*) as total')
            ->groupBy('date', 'status')->toBase()->cursor() as $row) {
            $key = Carbon::parse($row->date)->startOfWeek()->format('Y-m-d');
            $buckets[$key] ??= ['week' => $key, 'present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0];
            $field = strtolower($row->status);
            if (isset($buckets[$key][$field])) {
                $buckets[$key][$field] += (int) $row->total;
            }
        }
        $attendanceTrend = collect();
        for ($i = 0; $i < 8; $i++) {
            $week = $weekStart->copy()->addWeeks($i)->format('Y-m-d');
            $attendanceTrend->push($buckets[$week] ?? ['week' => $week, 'present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0]);
        }

        $rankedAreas = $areaScores->sortDesc();
        $bestArea = $rankedAreas->keys()->first() ?? 'N/A';
        // Finds the lowest measured activity score.
        $needsAttentionArea = $rankedAreas->filter(fn ($s) => $s !== null)->sort()->keys()->first() ?? 'N/A';

        $insights = [];
        if ($bestArea !== 'N/A') {
            $insights[] = __('analytics.insight_best_area', ['area' => $bestArea, 'pct' => round($rankedAreas[$bestArea])]);
        }
        if ($needsAttentionArea !== 'N/A' && $needsAttentionArea !== $bestArea) {
            $insights[] = __('analytics.insight_focus_area', ['area' => $needsAttentionArea, 'pct' => round($rankedAreas[$needsAttentionArea])]);
        }
        if ($totalAttendance > 0) {
            $insights[] = __('expert.attendance_observed', ['rate' => $attendanceRate, 'days' => $totalAttendance]);
        }
        if ($totalPlays === 0) {
            $insights[] = __('analytics.insight_no_games');
        }

        $name = $child->first_name;
        $narration = [
            'score' => $narrator->scoreTrend($scoreTrend, $name), 'areas' => $narrator->areas($areaScores, $name),
            'scaled' => $narrator->scaledBands($eccdBands, $name), 'standard' => $narrator->standardBands($eccdBands, $name),
            'games' => $narrator->gameScores($gamePerformance, array_column(GameCatalog::all(), 'name', 'slug'), $name),
            'attendance' => $narrator->weeklyAttendance($attendanceTrend, $name),
        ];

        return view('parent.dashboard', compact(
            'children', 'child', 'narration',
            'avgScore', 'overallAvg', 'attendanceRate', 'absentCount', 'lateCount',
            'scoredActivities', 'standardScore',
            'scoreTrend', 'gamePerformance', 'areaScores',
            'eccdBands', 'attendanceTrend', 'totalPlays',
            'bestArea', 'needsAttentionArea',
            'insights'
        ));
    }
}
