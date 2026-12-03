<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\ColorRounds;
use App\Games\GameDefinition;
use App\Games\StageSettings;

class ColorsGameController extends GameStageController
{
    protected const GAME = 'colors';

    // Builds circles with the requested number of matches and wrong colors.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $helper = (bool) request()->attributes->get('gameStudent')->color_helper;

        return ['rounds' => ColorRounds::matches($game, $stage, $helper)];
    }
}
