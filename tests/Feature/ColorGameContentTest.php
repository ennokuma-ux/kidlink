<?php

namespace Tests\Feature;

use App\Games\ColorGroup;
use App\Games\ColorRounds;
use App\Games\DifficultyTier;
use App\Games\GameCatalog;
use App\Games\GameLevels;
use App\Modules\Expert\Services\ExpertRuleImporter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

final class ColorGameContentTest extends TestCase
{
    // Checks every color pool and its rendered patterns against the shared palette.
    public function test_all_color_games_use_the_localized_palette_and_safe_tier_pools(): void
    {
        $levels = app(GameLevels::class);
        $palette = $levels->game('colors')->items;
        $data = json_decode(File::get(database_path('data/games/colors.json')), true, flags: JSON_THROW_ON_ERROR);
        $css = File::get(resource_path('css/app.css'));
        $this->assertSame('#B22222', $palette['red']['hex']);

        foreach ($palette as $color => $item) {
            $this->assertMatchesRegularExpression('/^#[A-F0-9]{6}$/', $item['hex']);
            $this->assertStringContainsString('[data-color-pattern="'.$item['pattern'].'"]', $css);
            foreach (['en', 'fil', 'hil'] as $locale) {
                $this->assertTrue(Lang::hasForLocale("colors.names.{$color}", $locale), "{$locale} does not name {$color}.");
            }
        }
        $this->assertSame(count($palette), count(array_unique(array_column($palette, 'pattern'))));

        foreach (GameCatalog::gamesForTopic('colors') as $entry) {
            $game = $levels->game($entry['slug']);
            $this->assertSame($palette, $game->items);
            foreach ([$game->practice, ...$game->levels] as $level) {
                $this->assertSame([], array_values(array_diff($level->itemPool, array_keys($palette))));
                $items = array_intersect_key($palette, array_flip($level->itemPool));
                $expected = match ($level->tier ?? DifficultyTier::Easy) {
                    DifficultyTier::Easy => [ColorGroup::Primary->value],
                    DifficultyTier::Medium => [ColorGroup::Primary->value, ColorGroup::Secondary->value],
                    DifficultyTier::Hard => [ColorGroup::Primary->value, ColorGroup::Secondary->value, ColorGroup::Shade->value],
                };
                $this->assertSame($expected, array_values(array_unique(array_column($items, 'group'))));
                foreach ($data['excluded_pairs'] as $pair) {
                    $this->assertNotSame([], array_values(array_diff($pair, $level->itemPool)));
                }

                $rounds = $entry['slug'] === 'colors-sort'
                    ? ColorRounds::sort($game, $level, true)
                    : ColorRounds::matches($game, $level, true);
                foreach ($rounds as $round) {
                    foreach ($round['circles'] ?? $round['buckets'] as $swatch) {
                        $item = $palette[$swatch['type']];
                        $this->assertSame($item['hex'], $swatch['hex']);
                        $this->assertSame($item['pattern'], $swatch['pattern']);
                    }
                }
            }
        }
    }

    // Rejects diagnostic language close to the game name in every language file and view.
    public function test_color_twins_is_described_only_as_play(): void
    {
        $context = '/color[-_]vision|Color Twins|Kambal na Kulay|Kaluha nga Kolor/i';
        $diagnostic = '/\b(?:eyesight|colou?r[ \t]+vision|colou?r[ \t-]*blind(?:ness)?|diagnos\w*|paningin|pagkabulag|pagdayagnos|daltonis\w*)\b/i';
        $files = [...File::allFiles(lang_path()), ...File::allFiles(resource_path('views'))];
        foreach ($files as $file) {
            $source = $file->getContents();
            $this->assertDoesNotMatchRegularExpression('/\bcolor check\b/i', $source, $file->getPathname());
            $lines = preg_split('/\R/', $source);
            $dedicated = str_contains($file->getPathname(), 'color-vision') || $file->getFilename() === 'color-match.blade.php';
            foreach ($lines as $index => $line) {
                if ($dedicated || preg_match($context, $line)) {
                    $nearby = array_slice($lines, max(0, $index - 3), 7);
                    $this->assertDoesNotMatchRegularExpression($diagnostic, implode("\n", $nearby), $file->getPathname());
                }
            }
        }

        $rules = array_column(app(ExpertRuleImporter::class)->read(), null, 'code');
        $advice = $rules['GAME-01']['then']['recommend'];
        $this->assertStringContainsString('Practice :topic', $advice['en']);
        foreach (['en', 'fil', 'hil'] as $locale) {
            $this->assertDoesNotMatchRegularExpression($diagnostic, $advice[$locale]);
        }
    }
}
