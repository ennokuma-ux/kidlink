<?php

namespace App\Modules\Analytics\Services;

use App\Games\GameCatalog;
use App\Models\ActivityAttendance;
use App\Models\Attendance;
use App\Models\GameScore;
use App\Models\Student;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Eccd\Services\EccdAnalytics;
use App\Services\AnalyticsService;
use Carbon\Carbon;

class ParentDashboardAnalytics
{
    // Receives the shared score distributions and accessible chart descriptions.
    public function __construct(private EccdAnalytics $eccd, private ChartNarrator $narrator) {}

    // Builds the existing analytics section for one linked child.
    public function forChild(Student $child): array
    {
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
        $presentCount = (int) ($attendanceCounts[AttendanceStatus::Present->value] ?? 0);
        $absentCount = (int) ($attendanceCounts[AttendanceStatus::Absent->value] ?? 0);
        $lateCount = (int) ($attendanceCounts[AttendanceStatus::Late->value] ?? 0);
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
            ->whereNotNull('activity_attendance.score')
            ->selectRaw('activities.type, AVG(activity_attendance.score) as avg_score')
            ->groupBy('activities.type')
            ->orderByDesc('avg_score')
            ->pluck('avg_score', 'type');

        $standardScore = $this->eccd->latest([$studentId])->value('standard_score');
        $eccdBands = $this->eccd->distributions([$studentId]);

        $weeks = config('kidlink.parent.attendance_chart_weeks');
        $weekStart = Carbon::today()->startOfWeek()->subWeeks($weeks - 1);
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
        for ($i = 0; $i < $weeks; $i++) {
            $week = $weekStart->copy()->addWeeks($i)->format('Y-m-d');
            $attendanceTrend->push($buckets[$week] ?? ['week' => $week, 'present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0]);
        }

        $bestArea = $areaScores->keys()->first();
        $needsAttentionArea = $areaScores->keys()->last();

        $insights = [];
        if ($bestArea !== null) {
            $insights[] = __('analytics.insight_best_area', ['area' => $bestArea, 'pct' => round($areaScores[$bestArea])]);
        }
        if ($needsAttentionArea !== null && $needsAttentionArea !== $bestArea) {
            $insights[] = __('analytics.insight_focus_area', ['area' => $needsAttentionArea, 'pct' => round($areaScores[$needsAttentionArea])]);
        }
        if ($totalAttendance > 0) {
            $insights[] = __('expert.attendance_observed', ['rate' => $attendanceRate, 'days' => $totalAttendance]);
        }
        if ($totalPlays === 0) {
            $insights[] = __('analytics.insight_no_games');
        }

        $name = $child->first_name;
        $narration = [
            'score' => $this->narrator->scoreTrend($scoreTrend, $name), 'areas' => $this->narrator->areas($areaScores, $name),
            'scaled' => $this->narrator->scaledBands($eccdBands, $name), 'standard' => $this->narrator->standardBands($eccdBands, $name),
            'games' => $this->narrator->gameScores($gamePerformance, array_column(GameCatalog::all(), 'name', 'slug'), $name),
            'attendance' => $this->narrator->weeklyAttendance($attendanceTrend, $name),
        ];

        return compact(
            'narration', 'avgScore', 'overallAvg', 'attendanceRate', 'absentCount', 'lateCount', 'scoredActivities',
            'standardScore', 'scoreTrend', 'gamePerformance', 'areaScores', 'eccdBands', 'attendanceTrend', 'totalPlays',
            'bestArea', 'needsAttentionArea', 'insights', 'totalAttendance'
        );
    }
}
