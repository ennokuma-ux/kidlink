<?php

namespace App\Games;

use App\Models\GameScore;
use App\Models\StudentGameAssignment;
use App\Models\User;
use App\Modules\Profiling\ChildAccess;
use App\Services\AnalyticsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class AssignedGameOverview
{
    // Shares the CDW child scope used by the class and individual assignment editor.
    public function __construct(private ChildAccess $access) {}

    // Summarizes catalog games assigned to active learners and their recorded attempts.
    public function forCdw(User $worker): array
    {
        $catalog = array_column(GameCatalog::all(), null, 'slug');
        $roster = $this->access->forCdw($worker)->where('students.is_active', true);
        $assignments = $this->assignments($worker)->whereIn('game_slug', array_keys($catalog));
        $individual = (clone $assignments)->whereIn('student_id', (clone $roster)->select('students.id'))
            ->groupBy('game_slug')->selectRaw('game_slug, COUNT(*) AS total')->pluck('total', 'game_slug');
        $classes = (clone $assignments)->whereNull('student_id')
            ->whereIn('class_name', (clone $roster)->select('students.class_name'))
            ->groupBy('game_slug')->selectRaw('game_slug, COUNT(*) AS total')->pluck('total', 'game_slug');
        $slugs = $individual->keys()->merge($classes->keys())->unique();
        $scores = $this->scores($worker, $roster, $slugs);
        $games = [];
        $scoredAttempts = 0;
        $accuracySum = 0.0;

        foreach ($catalog as $slug => $game) {
            if (! $slugs->contains($slug)) {
                continue;
            }
            $score = $scores->get($slug);
            $scoredAttempts += (int) ($score?->scored_attempts ?? 0);
            $accuracySum += (float) ($score?->accuracy_sum ?? 0);
            $games[] = $game + [
                'classes' => (int) $classes->get($slug, 0),
                'individuals' => (int) $individual->get($slug, 0),
                'played' => (int) ($score?->played ?? 0),
                'level' => $score?->highest_level,
                'average' => $score?->scored_attempts ? (int) round($score->accuracy_sum / $score->scored_attempts) : null,
            ];
        }

        return ['games' => $games, 'average' => $scoredAttempts > 0 ? (int) round($accuracySum / $scoredAttempts) : null];
    }

    // Selects assignments belonging to this worker.
    private function assignments(User $worker): Builder
    {
        return StudentGameAssignment::query()->where('student_game_assignments.teacher_id', $worker->id);
    }

    // Counts recorded scores only when the respective child still has the game assigned.
    private function scores(User $worker, Builder $roster, Collection $slugs): Collection
    {
        $eligible = $this->assignments($worker)->whereColumn('game_slug', 'game_scores.game_type')->where(
            // Matches a direct assignment or a class assignment for the scored child.
            fn (Builder $assigned) => $assigned->whereColumn('student_game_assignments.student_id', 'students.id')
                ->orWhere(
                    // Distinguishes a class assignment from a direct assignment in the same class.
                    fn (Builder $group) => $group->whereNull('student_game_assignments.student_id')
                        ->whereColumn('student_game_assignments.class_name', 'students.class_name')));
        $accuracy = AnalyticsService::ATTEMPT_ACCURACY_SQL;

        return GameScore::query()->joinSub($roster->select(['students.id', 'students.class_name']), 'students', 'students.id', '=', 'game_scores.student_id')
            ->whereIn('game_type', $slugs)->whereExists($eligible->selectRaw('1')->toBase())
            ->selectRaw('game_type, COUNT(DISTINCT game_scores.student_id) AS played, MAX(level) AS highest_level')
            ->selectRaw("SUM($accuracy) AS accuracy_sum, COUNT($accuracy) AS scored_attempts")
            ->groupBy('game_type')->get()->keyBy('game_type');
    }
}
