<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class LettersGameController extends GameStageController
{
    protected const GAME = 'letters';

    // Builds mixed-case letter prompts with the configured matches and distractors.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $focus = $stage->focusItems;
        $review = array_values(array_diff($stage->itemPool, $focus));
        shuffle($focus);
        shuffle($review);
        $targets = array_merge($focus, $review);
        $rounds = [];

        for ($index = 0; $index < $stage->rounds; $index++) {
            $target = $targets[$index % count($targets)];
            $others = $game->distractors($stage, $target, array_diff($stage->itemPool, [$target]));
            $letters = array_fill(0, $stage->correctPerRound, $target);
            for ($distractor = 0; $distractor < $stage->distractors; $distractor++) {
                $letters[] = $others[$distractor % count($others)];
            }
            shuffle($letters);

            $options = [];
            foreach ($letters as $letter) {
                $options[] = [
                    'type' => $letter,
                    'char' => $letter,
                    'name' => $letter,
                    'color' => $game->items[$letter]['hex'],
                    'isMatch' => $letter === $target,
                ];
            }

            $rounds[] = [
                'target' => $target,
                'targetUpper' => strtoupper($target),
                'targetLower' => strtolower($target),
                'targetColor' => $game->items[$target]['hex'],
                'matchesNeeded' => $stage->correctPerRound,
                'options' => $options,
            ];
        }

        $alphabet = $stage->itemPool;
        sort($alphabet);

        return ['rounds' => $rounds, 'alphabet' => $alphabet];
    }
}
