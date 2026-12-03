<?php

namespace App\Games;

use App\Models\Student;
use App\Services\AnalyticsService;
use Illuminate\Support\Facades\DB;

final class GameProgress
{
    // Shares the same game rules across student pages and CDW views.
    public function __construct(private readonly GameLevels $levels) {}

    // Records a Practice completion atomically without touching scored attempts.
    public function completePractice(Student $student, string $slug): void
    {
        $completedAt = now();

        DB::table('game_practice_completions')->upsert([
            'student_id' => $student->id,
            'game_slug' => $slug,
            'first_completed_at' => $completedAt,
            'last_completed_at' => $completedAt,
            'times_completed' => 1,
        ], ['student_id', 'game_slug'], [
            'first_completed_at' => DB::raw('CASE WHEN excluded.first_completed_at < game_practice_completions.first_completed_at THEN excluded.first_completed_at ELSE game_practice_completions.first_completed_at END'),
            'last_completed_at' => DB::raw('CASE WHEN excluded.last_completed_at > game_practice_completions.last_completed_at THEN excluded.last_completed_at ELSE game_practice_completions.last_completed_at END'),
            'times_completed' => DB::raw('game_practice_completions.times_completed + 1'),
        ]);
    }

    // Returns one child's current level and total stars for a game.
    public function forStudent(Student $student, string $slug): array
    {
        return $this->forStudents([$student->id], [$slug])[$student->id][$slug]
            ?? ['level' => 0, 'score' => 0];
    }

    // Reports average scored accuracy and the highest unlocked tier for each game topic.
    public function byTopic(Student $student): array
    {
        $catalog = GameCatalog::all();
        $slugs = array_column($catalog, 'slug');
        $progress = $this->forStudents([$student->id], $slugs)[$student->id] ?? [];
        $tiers = array_flip(array_column(DifficultyTier::cases(), 'value'));
        $cases = implode(' ', array_fill(0, count($catalog), 'WHEN ? THEN CAST(? AS VARCHAR)'));
        $bindings = [];
        foreach ($catalog as $game) {
            array_push($bindings, $game['slug'], $game['topic']);
        }

        $scores = DB::table('game_scores')->where('student_id', $student->id)->whereIn('game_type', $slugs)
            ->selectRaw("CASE game_type {$cases} END AS topic", $bindings)
            ->selectRaw('ROUND('.AnalyticsService::ACCURACY_SQL.') AS accuracy')->groupBy('topic')->pluck('accuracy', 'topic');

        $topics = array_fill_keys(GameCatalog::TOPICS, ['accuracy' => null, 'tier' => null]);
        foreach ($topics as $topic => &$row) {
            $row['accuracy'] = $scores->get($topic) === null ? null : (int) $scores->get($topic);
        }
        unset($row);
        foreach ($catalog as $game) {
            $level = $progress[$game['slug']]['level'] ?? 0;
            if ($level === 0) {
                continue;
            }

            $tier = $this->levels->level($game['slug'], $level)->tier;
            $current = $topics[$game['topic']]['tier'];
            if ($current === null || $tiers[$tier->value] > $tiers[$current->value]) {
                $topics[$game['topic']]['tier'] = $tier;
            }
        }

        return $topics;
    }

    // Aggregates scored progress and Practice access for a page of children in SQL.
    public function forStudents(array $studentIds, array $slugs): array
    {
        if ($studentIds === [] || $slugs === []) {
            return [];
        }

        $thresholdCases = implode(' ', array_fill(0, count($slugs), 'WHEN ? THEN CAST(? AS INTEGER)'));
        $bindings = [];
        $definitions = [];
        foreach ($slugs as $slug) {
            $definitions[$slug] = $this->levels->game($slug);
            array_push($bindings, $slug, $definitions[$slug]->minAccuracy);
        }

        $accuracy = AnalyticsService::ATTEMPT_ACCURACY_SQL;
        $scores = DB::table('game_scores')
            ->whereIn('student_id', $studentIds)
            ->whereIn('game_type', $slugs)
            ->selectRaw('student_id, game_type, MAX(level) AS played, SUM(score) AS total_score')
            ->selectRaw("MAX(CASE WHEN ROUND({$accuracy}) >= CASE game_type {$thresholdCases} END THEN level END) AS qualifying", $bindings)
            ->groupBy('student_id', 'game_type')
            ->get();

        $progress = [];
        $practices = DB::table('game_practice_completions')
            ->whereIn('student_id', $studentIds)
            ->whereIn('game_slug', $slugs)
            ->get(['student_id', 'game_slug']);
        foreach ($practices as $practice) {
            $progress[$practice->student_id][$practice->game_slug] = ['level' => 1, 'score' => 0];
        }
        foreach ($scores as $score) {
            $progress[$score->student_id][$score->game_type] = [
                'level' => min(count($definitions[$score->game_type]->levels), max(1, (int) $score->played, (int) $score->qualifying + 1)),
                'score' => (int) $score->total_score,
            ];
        }

        return $progress;
    }
}
