<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class AnimalsGameController extends GameStageController
{
    protected const GAME = 'animals';

    // Builds one named animal prompt and its competing pictures per round.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $rounds = [];
        for ($index = 0; $index < $stage->rounds; $index++) {
            $focus = $stage->focusItems;
            $pool = $stage->itemPool;
            $target = $focus !== [] && random_int(0, 2) > 0 ? $focus[array_rand($focus)] : $pool[array_rand($pool)];
            $keys = $game->distractors($stage, $target, array_diff($pool, [$target]));
            $keys[] = $target;
            shuffle($keys);

            $options = [];
            foreach ($keys as $key) {
                $options[] = [
                    'type' => $key,
                    'name' => __("games_levels.items.{$key}"),
                    'emoji' => asset('assets/icons/'.$game->items[$key]['icon'].'.svg'),
                    'isMatch' => $key === $target,
                ];
            }

            $rounds[] = [
                'target' => $target,
                'targetName' => __("games_levels.items.{$target}"),
                'targetEmoji' => asset('assets/icons/'.$game->items[$target]['icon'].'.svg'),
                'options' => $options,
            ];
        }

        return ['rounds' => $rounds];
    }
}
