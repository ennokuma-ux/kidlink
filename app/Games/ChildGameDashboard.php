<?php

namespace App\Games;

use App\Models\GameScore;
use App\Models\Point;
use App\Models\Student;
use App\Support\GameAssignmentAccess;
use Illuminate\Database\Eloquent\Builder;

final class ChildGameDashboard
{
    // Builds the bounded game catalog and recent activity preview for the child.
    public function picker(Student $student): array
    {
        $assigned = GameAssignmentAccess::slugsFor($student);
        $highestLevels = GameScore::query()->where('student_id', $student->id)->whereIn('game_type', $assigned)
            ->selectRaw('game_type, MAX(level) AS highest_level')->groupBy('game_type')->pluck('highest_level', 'game_type');
        $topicCounts = array_fill_keys(GameCatalog::TOPICS, 0);
        $games = [];

        foreach (GameCatalog::all() as $game) {
            if (! in_array($game['slug'], $assigned, true)) {
                continue;
            }
            $topicCounts[$game['topic']]++;
            $games[] = $game + ['highestLevel' => (int) $highestLevels->get($game['slug'], 0)];
        }

        return [
            'games' => $games,
            'topicCounts' => $topicCounts,
            'recentActivity' => Point::getRecentActivity($student->id, config('kidlink.games.recent_activity_limit')),
        ];
    }

    // Reads the child's saved scores and point awards, including today's points, without loading the full history.
    public function stats(Student $student): array
    {
        $scores = GameScore::query()->where('student_id', $student->id);
        $summary = (clone $scores)->selectRaw('COUNT(*) AS played, AVG(CASE
            WHEN CAST(total AS BIGINT) + COALESCE(mistakes, 0) > 0
            THEN 100.0 * score / (CAST(total AS BIGINT) + COALESCE(mistakes, 0))
            ELSE 0 END) AS accuracy')->first();
        $today = now()->startOfDay();

        return [
            'total_points' => Point::getTotalPoints($student->id),
            'games_played' => (int) $summary->played,
            'streak' => $this->streak(clone $scores),
            'avg_score' => (int) round($summary->accuracy ?? 0),
            'points_today' => (int) Point::query()->where('student_id', $student->id)->where('created_at', '>=', $today)
                ->where('created_at', '<', $today->copy()->addDay())->sum('points_earned'),
        ];
    }

    // Counts consecutive wins from the configured window of most recent scores.
    private function streak(Builder $scores): int
    {
        $recent = $scores->orderByDesc('created_at')->orderByDesc('id')
            ->limit(config('kidlink.games.streak_window'))->get(['score', 'total']);
        $threshold = config('kidlink.games.streak_win_fraction');
        $streak = 0;

        foreach ($recent as $score) {
            if ($score->score < $score->total * $threshold) {
                break;
            }
            $streak++;
        }

        return $streak;
    }
}
