<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class ColorVisionGameController extends GameStageController
{
    protected const GAME = 'color-vision';

    // Builds dot plates with the original palettes and a growing number tray.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $order = [];
        while (count($order) < $stage->rounds) {
            $batch = $stage->itemPool;
            shuffle($batch);
            array_push($order, ...$batch);
        }

        $values = $stage->values();
        $pool = $values;
        $previous = null;
        $rounds = [];
        foreach (array_slice($order, 0, $stage->rounds) as $type) {
            if ($pool === []) {
                $pool = $values;
            }

            $available = array_diff($pool, [$previous]);
            $answer = $available[array_rand($available)];
            $pool = array_diff($pool, [$answer]);
            $previous = $answer;

            $options = $game->distractors($stage, $answer, array_diff($values, [$answer]));
            $options[] = $answer;
            shuffle($options);

            $rounds[] = $game->items[$type] + [
                'plate' => $type,
                'answer' => $answer,
                'options' => $options,
                'seed' => random_int(1, 2147483646),
            ];
        }

        return ['rounds' => $rounds];
    }
}
