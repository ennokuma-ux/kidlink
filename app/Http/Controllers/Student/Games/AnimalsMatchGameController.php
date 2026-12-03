<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class AnimalsMatchGameController extends GameStageController
{
    protected const GAME = 'animals-match';

    // Builds animal twin boards with an independent tray for each round.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $rounds = [];
        for ($index = 0; $index < $stage->rounds; $index++) {
            $targets = [];
            foreach ($game->boardItems($stage) as $pair => $key) {
                $targets[] = [
                    'pair' => $pair + 1,
                    'name' => __("games_levels.items.{$key}"),
                    'image' => asset('assets/images/game/creatures/'.$game->items[$key]['icon'].'.webp'),
                ];
            }

            shuffle($targets);
            $tray = $targets;
            shuffle($tray);
            $rounds[] = ['targets' => $targets, 'tray' => $tray];
        }

        return ['rounds' => $rounds, 'totalPairs' => $stage->totalAnswers()];
    }
}
