<?php

namespace Tests\Feature;

use App\Games\DifficultyTier;
use App\Games\GameCatalog;
use App\Games\GameDifficultyDocument;
use App\Games\GameLevels;
use App\Games\LevelSettings;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use UnexpectedValueException;

final class GameLevelsDataTest extends TestCase
{
    // Checks the level curves, localized fields, and Record 2 references for every game.
    public function test_all_game_definitions_are_complete_and_increase_in_difficulty(): void
    {
        $levels = app(GameLevels::class);
        $record = json_decode(File::get(database_path('data/eccd/record-2.json')), true, 512, JSON_THROW_ON_ERROR);
        $references = array_column($record['domains'], 'items', 'key');

        $this->assertCount(10, GameCatalog::all());
        foreach (GameCatalog::all() as $entry) {
            $slug = $entry['slug'];
            $game = $levels->game($slug);
            $this->assertSame($game, $levels->game($slug));
            $this->assertCount(8, $game->levels);
            $this->assertContains($levels->practice($slug)->rounds, [2, 3]);
            $this->assertIsArray(trans($game->practice->contentKey));
            $earlier = null;

            foreach ($game->levels as $level) {
                $this->assertInstanceOf(LevelSettings::class, $level);
                $this->assertNotSame($level->titleKey, trans($level->titleKey));
                $this->assertNotSame($level->descriptionKey, trans($level->descriptionKey));
                $this->assertSame($level->tier !== DifficultyTier::Easy, $level->lookAlikeDistractors);
                $this->assertSame($level->tier !== DifficultyTier::Hard, $level->mascotClue);

                if ($earlier !== null) {
                    foreach (['rounds', 'choices', 'distractors', 'correctPerRound', 'hintAfterSeconds'] as $field) {
                        $this->assertGreaterThanOrEqual($earlier->$field, $level->$field, "{$slug} {$level->level} {$field}");
                    }
                    if ($earlier->tier !== $level->tier) {
                        $this->assertTrue(
                            $level->rounds > $earlier->rounds || $level->choices > $earlier->choices
                                || count($level->itemPool) > count($earlier->itemPool) || $level->maxValue > $earlier->maxValue,
                            "{$slug} must get harder at level {$level->level}."
                        );
                    }
                }

                $earlier = $level;
            }
            foreach ($game->eccdItems as $reference) {
                $this->assertArrayHasKey($reference['domain'], $references);
                $this->assertContains($reference['item'], array_column($references[$reference['domain']], 'number'));
            }
        }
    }

    // Lists malformed fields that must identify their location in a definition.
    public static function corruptFields(): array
    {
        return [
            'missing level' => ['levels.8'],
            'unknown tier' => ['tiers.nightmare'],
            'round range' => ['levels.1.rounds'],
            'hint range' => ['practice.hint_after_seconds'],
            'insufficient options' => ['levels.1.max_value'],
        ];
    }

    #[DataProvider('corruptFields')]
    // Rejects invalid settings with the source filename and field.
    public function test_broken_files_are_rejected(string $field): void
    {
        $data = json_decode(File::get(database_path('data/games/numbers.json')), true, 512, JSON_THROW_ON_ERROR);
        match ($field) {
            'levels.8' => array_pop($data['levels']),
            'tiers.nightmare' => $data['tiers']['nightmare'] = [8, 9],
            'levels.1.rounds' => $data['levels'][0]['rounds'] = 0,
            'practice.hint_after_seconds' => $data['practice']['hint_after_seconds'] = 500,
            'levels.1.max_value' => $data['levels'][0]['max_value'] = 2,
        };
        $directory = sys_get_temp_dir().'/kidlink-game-levels-'.bin2hex(random_bytes(8));
        File::makeDirectory($directory);
        $path = $directory.'/numbers.json';
        File::put($path, json_encode($data, JSON_THROW_ON_ERROR));

        try {
            $this->expectException(UnexpectedValueException::class);
            $this->expectExceptionMessage("numbers.json [{$field}]");
            (new GameLevels($directory))->game('numbers');
        } finally {
            File::delete($path);
            rmdir($directory);
        }
    }

    // Compares the published guide with the output of the command's renderer.
    public function test_game_difficulty_document_matches_the_data(): void
    {
        $expected = app(GameDifficultyDocument::class)->render(app(GameLevels::class));
        $published = File::get(base_path('docs/games/difficulty.md'));

        $this->assertSame($expected, str_replace("\r\n", "\n", $published));
    }
}
