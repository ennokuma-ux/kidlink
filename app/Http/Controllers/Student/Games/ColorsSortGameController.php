<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class ColorsSortGameController extends GameStageController
{
    protected const GAME = 'colors-sort';

    // Builds matching drops and buckets from the existing color palette.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $rounds = [];
        for ($index = 0; $index < $stage->rounds; $index++) {
            $buckets = [];
            foreach ($game->boardItems($stage) as $key) {
                $name = __("games_levels.items.{$key}");
                $buckets[] = ['type' => $key, 'name' => $name, 'hex' => $game->items[$key]['hex'], 'marker' => $name];
            }

            shuffle($buckets);
            $tray = $buckets;
            shuffle($tray);
            $rounds[] = ['buckets' => $buckets, 'tray' => $tray];
        }

        return ['rounds' => $rounds];
    }
}
