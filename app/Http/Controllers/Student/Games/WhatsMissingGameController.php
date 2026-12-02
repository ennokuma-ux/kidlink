<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class WhatsMissingGameController extends GameStageController
{
    protected const GAME = 'whats-missing';

    // Builds a sequence and its answer choices for each prompt.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $rounds = [];
        for ($index = 0; $index < $stage->rounds; $index++) {
            $rounds[] = $this->makeRound($game, $stage);
        }

        return ['rounds' => $rounds];
    }

    // Hides an interior value and selects options absent from the sequence.
    private function makeRound(GameDefinition $game, StageSettings $stage): array
    {
        $step = $stage->sequenceStep;
        $length = $stage->sequenceLength;
        $highestStart = $stage->maxValue - ($length - 1) * $step;
        $start = random_int($stage->minValue, $highestStart);
        $sequence = range($start, $start + ($length - 1) * $step, $step);
        $gap = random_int(1, $length - 2);
        $answer = $sequence[$gap];

        $choices = $game->distractors($stage, $answer, array_diff($stage->values(), $sequence));
        $choices[] = $answer;
        shuffle($choices);
        $sequence[$gap] = null;

        return ['sequence' => $sequence, 'answer' => $answer, 'choices' => $choices, 'start' => $start, 'step' => $step];
    }
}
