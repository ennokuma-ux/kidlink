<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\ColorRounds;
use App\Games\GameDefinition;
use App\Games\StageSettings;

class ColorsSortGameController extends GameStageController
{
    protected const GAME = 'colors-sort';

    // Builds matching drops and buckets from the existing color palette.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $helper = (bool) request()->attributes->get('gameStudent')->color_helper;

        return ['rounds' => ColorRounds::sort($game, $stage, $helper)];
    }
}
