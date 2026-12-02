<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\GameDefinition;
use App\Games\StageSettings;

class ShapesBingoGameController extends GameStageController
{
    protected const GAME = 'shapes-bingo';

    // Fills a bingo card and produces exactly one call for every cell.
    protected function gameData(GameDefinition $game, StageSettings $stage): array
    {
        $types = $game->boardItems($stage);
        $cells = [];
        for ($index = 0; $index < $stage->choices; $index++) {
            $key = $types[$index % count($types)];
            $shape = $game->items[$key];
            $cells[] = [
                'id' => $index + 1,
                'type' => $key,
                'name' => __("games_levels.items.{$key}"),
                'image' => asset('assets/images/game/shapes/shape imgs/'.$shape['file']),
                'color' => $shape['hex'],
                'scale' => ($shape['scale_percent'] ?? 100) / 100,
            ];
        }
        shuffle($cells);

        // Omits the board position from the caller's payload.
        $calls = array_map(fn (array $cell): array => array_diff_key($cell, ['id' => true]), $cells);
        shuffle($calls);

        return ['cells' => $cells, 'calls' => $calls, 'columns' => $stage->columns, 'totalCells' => $stage->totalAnswers()];
    }
}
