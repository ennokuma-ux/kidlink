<?php

namespace App\Games;

use App\Models\ActivityAttendance;
use App\Models\GameScore;
use App\Models\Student;
use App\Services\AnalyticsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ParentGameResults
{
    // Reads the configured final level for each scored game.
    public function __construct(private GameLevels $levels) {}

    // Reads the newest completed level for the selected child.
    public function latest(Student $child): ?array
    {
        $score = $this->scores($child)->orderByDesc('updated_at')->orderByDesc('id')->first();

        return $score === null ? null : $this->present($score);
    }

    // Aggregates game results in SQL and pages the game and classroom histories independently.
    public function forChild(Student $child, mixed $filter): array
    {
        $scores = $this->scores($child);
        $tiers = config('kidlink.parent.score_tiers');
        $scored = DB::query()->fromSub((clone $scores)->toBase(), 'scored');
        $stats = (clone $scored)->selectRaw(
            'COUNT(*) AS levels, ROUND(AVG(accuracy)) AS average,
             SUM(CASE WHEN accuracy >= ? THEN 1 ELSE 0 END) AS excellent,
             SUM(CASE WHEN accuracy >= ? AND accuracy < ? THEN 1 ELSE 0 END) AS good,
             SUM(CASE WHEN accuracy < ? THEN 1 ELSE 0 END) AS needs_work',
            [$tiers['excellent'], $tiers['good'], $tiers['excellent'], $tiers['good']]
        )->first();
        $catalogOrder = array_flip(array_column(GameCatalog::all(), 'slug'));
        $byGame = $scored->selectRaw(
            'game_type, COUNT(*) AS levels, MAX(level) AS highest_level, ROUND(AVG(accuracy)) AS accuracy, SUM(mistakes) AS mistakes'
        )->groupBy('game_type')->get()->sortBy(
            // Keeps the game catalogue order and puts older titles after current titles.
            fn (object $row) => $catalogOrder[$row->game_type] ?? PHP_INT_MAX
        )->values();
        $game = is_string($filter) && $byGame->contains('game_type', $filter) ? $filter : '';
        if ($game !== '') {
            $scores->where('game_type', $game);
        }

        $pageSize = config('kidlink.parent.score_page_size');
        $history = $scores->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate($pageSize, pageName: 'games_page')->withQueryString()->through($this->present(...));
        $activityResults = ActivityAttendance::where('student_id', $child->id)->whereNotNull('score')
            ->with('activity:id,title')->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($pageSize, ['id', 'activity_id', 'score', 'created_at'], 'activities_page')->withQueryString();

        $completedGames = $byGame->filter(
            // Counts catalogue games with a score on their final configured level.
            fn (object $row): bool => isset($catalogOrder[$row->game_type])
                && (int) $row->highest_level === count($this->levels->game($row->game_type)->levels)
        )->count();

        return compact('stats', 'byGame', 'game', 'history', 'activityResults', 'completedGames');
    }

    // Resolves the localized current title and supports a retired catalogue entry.
    public static function title(string $slug): string
    {
        return GameCatalog::game($slug)['name'] ?? ucwords(str_replace('-', ' ', $slug));
    }

    // Uses the same stored percentage and legacy attempt-based fallback for summaries and rows.
    private function scores(Student $child): Builder
    {
        $accuracy = 'COALESCE(percentage, ROUND('.AnalyticsService::ATTEMPT_ACCURACY_SQL.'), 0)';

        return $child->gameScores()->getQuery()->select('game_scores.*')->selectRaw(
            "CASE WHEN $accuracy < 0 THEN 0 WHEN $accuracy > 100 THEN 100 ELSE $accuracy END AS accuracy"
        );
    }

    // Formats one stored level and retains the best attempt details.
    private function present(GameScore $score): array
    {
        $seconds = (int) $score->time_taken;

        return [
            'game' => self::title($score->game_type),
            'level' => (int) $score->level,
            'score' => (int) $score->score,
            'total' => (int) $score->total,
            'mistakes' => (int) $score->mistakes,
            'accuracy' => (int) $score->accuracy,
            'time' => $this->formatTime($seconds),
            'played_at' => $score->updated_at ?? $score->created_at,
        ];
    }

    // Formats elapsed seconds and leaves play time blank for older rows.
    private function formatTime(int $seconds): ?string
    {
        if ($seconds <= 0) {
            return null;
        }

        return $seconds >= 60 ? sprintf('%dm %02ds', intdiv($seconds, 60), $seconds % 60) : $seconds.'s';
    }
}
