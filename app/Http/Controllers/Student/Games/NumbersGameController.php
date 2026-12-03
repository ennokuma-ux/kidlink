<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class NumbersGameController extends GameStageController
{
    protected const GAME = 'numbers';

    // Builds counting prompts with the level's number range and option count.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $pool = $stage->values();
        $icons = array_keys($game->items);
        $rounds = [];

        for ($index = 0; $index < $stage->rounds; $index++) {
            $target = $index === 0 ? $stage->maxValue : $pool[array_rand($pool)];
            $icon = $icons[array_rand($icons)];
            $options = $game->distractors($stage, $target, array_diff($pool, [$target]));
            $options[] = $target;
            shuffle($options);

            $rounds[] = [
                'target' => $target,
                'icon' => asset($game->items[$icon]['file']),
                'name' => __("games_levels.objects.{$icon}"),
                'options' => $options,
            ];
        }

        return ['rounds' => $rounds];
    }
}
