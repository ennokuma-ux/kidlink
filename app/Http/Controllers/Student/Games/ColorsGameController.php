<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class ColorsGameController extends GameStageController
{
    protected const GAME = 'colors';

    // Builds circles with the requested number of matches and wrong colors.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $rounds = [];
        for ($index = 0; $index < $stage->rounds; $index++) {
            $focus = $stage->focusItems;
            $pool = $stage->itemPool;
            $target = $focus !== [] && random_int(0, 1) === 1 ? $focus[array_rand($focus)] : $pool[array_rand($pool)];
            $wrong = $game->distractors($stage, $target, array_diff($pool, [$target]));
            $keys = array_merge(array_fill(0, $stage->correctPerRound, $target), $wrong);
            shuffle($keys);

            $circles = [];
            foreach ($keys as $key) {
                $name = __("games_levels.items.{$key}");
                $circles[] = [
                    'type' => $key,
                    'name' => $name,
                    'hex' => $game->items[$key]['hex'],
                    'marker' => $name,
                    'isMatch' => $key === $target,
                ];
            }

            $name = __("games_levels.items.{$target}");
            $rounds[] = [
                'target' => $target,
                'targetName' => $name,
                'targetHex' => $game->items[$target]['hex'],
                'targetMarker' => $name,
                'matchesNeeded' => $stage->correctPerRound,
                'circles' => $circles,
            ];
        }

        return ['rounds' => $rounds];
    }
}
