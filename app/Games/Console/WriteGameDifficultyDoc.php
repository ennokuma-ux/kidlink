<?php

namespace App\Games\Console;

use App\Games\GameDifficultyDocument;
use App\Games\GameLevels;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

final class WriteGameDifficultyDoc extends Command
{
    protected $signature = 'kidlink:games-doc';

    protected $description = 'Generate the game difficulty guide from the versioned JSON';

    // Writes the guide using the validated game definitions.
    public function handle(GameLevels $levels, GameDifficultyDocument $document): int
    {
        $directory = base_path('docs/games');
        File::ensureDirectoryExists($directory);

        return File::put($directory.'/difficulty.md', $document->render($levels)) === false
            ? self::FAILURE
            : self::SUCCESS;
    }
}
