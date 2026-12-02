<?php

namespace App\Modules\Expert\Facts;

use App\Games\GameCatalog;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Services\AnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class GameFacts implements FactProvider
{
    // Ranks recorded level completions by recency and uses analytics' accuracy formula.
    public function load(Collection $enrollments, SchoolYear $year, CarbonImmutable $today): array
    {
        $source = DB::table('game_scores')->whereIntegerInRaw('student_id', $enrollments->pluck('student_id'))->where('level', '>', 0)
            ->where('created_at', '<', $today->addDay()->toDateTimeString())->select('game_scores.*');
        [$topicSql, $topicBindings] = $this->topics();
        $source->selectRaw($topicSql, $topicBindings);
        $ranked = DB::query()->fromSub($source, 'topic_scores')
            ->selectRaw('*, ROW_NUMBER() OVER (PARTITION BY student_id, topic ORDER BY created_at DESC, id DESC) AS position');
        $recent = DB::query()->fromSub($ranked, 'recent_levels')->where('position', '<=', max(1, config('kidlink.expert.games.recent_levels')));
        $groups = DB::query()->fromSub(clone $recent, 'game_scores')->groupBy('student_id', 'topic')
            ->selectRaw('student_id, topic, COUNT(*) AS levels, '.AnalyticsService::ACCURACY_SQL.' AS accuracy')->get();
        $records = $recent->orderBy('position')->orderBy('id')->get(['id', 'student_id', 'topic', 'game_type', 'level', 'created_at', 'score', 'total', 'mistakes'])
            ->groupBy(['student_id', 'topic']);

        $output = [];
        foreach ($groups as $group) {
            $levels = $records[$group->student_id][$group->topic]->toArray();
            $set = $output[$group->student_id] ??= new FactSet;
            $evidence = ['source' => 'games', 'date' => substr($levels[0]->created_at, 0, 10), 'levels' => $levels];
            $tokens = ['topic' => __('games.'.$group->topic)];
            if ($tokens['topic'] === 'games.'.$group->topic) {
                $tokens['topic'] = str($group->topic)->replace(['_', '-'], ' ')->title()->toString();
            }
            $set->put('game.topic.levels', new Fact((int) $group->levels, $evidence, $levels, $tokens), $group->topic);
            $set->put('game.topic.accuracy', new Fact($group->accuracy === null ? null : (float) $group->accuracy, $evidence, $levels, $tokens), $group->topic);
        }

        return $output;
    }

    // Maps game variants to their shared catalog topic without grouping every row in PHP.
    private function topics(): array
    {
        $conditions = [];
        $bindings = [];
        foreach (GameCatalog::all() as $game) {
            $conditions[] = 'WHEN ? THEN ?';
            $bindings[] = $game['slug'];
            $bindings[] = $game['topic'];
        }

        return ['CASE CAST(game_type AS TEXT) '.implode(' ', $conditions).' ELSE CAST(game_type AS TEXT) END AS topic', $bindings];
    }
}
