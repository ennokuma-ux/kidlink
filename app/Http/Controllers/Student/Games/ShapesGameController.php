<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class ShapesGameController extends GameStageController
{
    protected const GAME = 'shapes';

    // Builds a tray and matching silhouette holes for every round.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $rounds = [];
        for ($index = 0; $index < $stage->rounds; $index++) {
            $holes = [];
            foreach ($game->boardItems($stage) as $key) {
                $shape = $game->items[$key];
                $holes[] = [
                    'type' => $key,
                    'name' => __("games_levels.items.{$key}"),
                    'image' => 'assets/images/game/shapes/shape imgs/'.$shape['file'],
                    'color' => $shape['hex'],
                    'hue' => $shape['hue'],
                    'scale' => ($shape['scale_percent'] ?? 100) / 100,
                ];
            }
            shuffle($holes);
            $tray = $holes;
            shuffle($tray);
            $rounds[] = ['holes' => $holes, 'tray' => $tray];
        }

        return ['rounds' => $rounds];
    }
}
