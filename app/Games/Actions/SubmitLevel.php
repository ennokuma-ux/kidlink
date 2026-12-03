<?php

namespace App\Games\Actions;

use App\Games\GameLevels;
use App\Games\GameProgress;
use App\Models\Student;
use App\Services\LevelCompletionRecorder;
use Illuminate\Validation\ValidationException;

final class SubmitLevel
{
    // Shares scored submission behavior between current and legacy endpoints.
    public function __construct(
        private readonly GameLevels $levels,
        private readonly GameProgress $progress,
        private readonly LevelCompletionRecorder $recorder,
    ) {}

    // Validates access and the server-owned denominator before recording an attempt.
    public function execute(Student $student, string $slug, int $level, array $input): array
    {
        $game = $this->levels->game($slug);
        $stage = $game->levels[$level] ?? abort(404);
        $current = $this->progress->forStudent($student, $slug)['level'];
        abort_if($level > $current, 403, __('games_progress.level_locked'));

        $expectedTotal = $stage->totalAnswers();
        $score = (int) $input['score'];
        if ($score > $expectedTotal) {
            throw ValidationException::withMessages([
                'score' => __('validation.max.numeric', ['attribute' => 'score', 'max' => $expectedTotal]),
            ]);
        }

        $result = $this->recorder->record(
            student: $student,
            gameType: $slug,
            level: $level,
            expectedTotal: $expectedTotal,
            score: $score,
            mistakes: (int) ($input['mistakes'] ?? 0),
            timeTaken: isset($input['time_taken']) ? (int) $input['time_taken'] : null,
        );

        $unlocked = $level < count($game->levels)
            && ($current > $level || ($result['completed'] && $this->progress->forStudent($student, $slug)['level'] > $level));

        return $result + [
            'unlocked' => $unlocked,
            'next_level_unlocked' => $unlocked,
            'newly_unlocked' => $unlocked && $current === $level,
        ];
    }
}
