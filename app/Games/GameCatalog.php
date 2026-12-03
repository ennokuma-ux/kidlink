<?php

namespace App\Games;

/**
 * The single registry of student games.
 *
 * Each game supplies an illustration and a fallback icon for the child interface.
 *
 * A game belongs to a topic (Shapes, Colors, Letters, Animals, Numbers) and a
 * topic may hold several games, each with its own gameplay, slug, levels and
 * scoring. Adding a new entry here (plus its controller, views and routes)
 * automatically surfaces it in the home grid and in the in-game switcher.
 */
class GameCatalog
{
    /** Ordered topic slugs. Kept in the same order the home page lists them. */
    public const TOPICS = ['letters', 'numbers', 'colors', 'shapes', 'animals'];

    // Lists registered games with localized display text where supplied.
    public static function all(?string $locale = null): array
    {
        return [
            [
                'topic' => 'letters',
                'slug' => 'letters',
                'name' => 'Letters',
                'desc' => 'Learn the alphabet!',
                'image' => 'assets/images/game/icons/letters.webp',
                'icon' => 'abc',
            ],
            [
                'topic' => 'numbers',
                'slug' => 'numbers',
                'name' => 'Numbers',
                'desc' => 'Count and calculate!',
                'image' => 'assets/images/game/icons/numbers.webp',
                'icon' => 'calculator',
            ],
            [
                'topic' => 'numbers',
                'slug' => 'whats-missing',
                'name' => 'What\'s Missing?',
                'desc' => 'Find the missing number in the sequence!',
                'image' => 'assets/images/game/icons/whats-missing.webp',
                'icon' => 'lightbulb',
            ],
            [
                'topic' => 'colors',
                'slug' => 'colors',
                'name' => 'Colors',
                'desc' => 'Identify colors!',
                'image' => 'assets/images/game/icons/colors.webp',
                'icon' => 'color-palette',
            ],
            [
                'topic' => 'colors',
                'slug' => 'colors-sort',
                'name' => 'Color Sort',
                'desc' => 'Drag each paint drop into its matching bucket!',
                'image' => 'assets/images/game/icons/colors-sort.webp',
                'icon' => 'water',
            ],
            [
                'topic' => 'colors',
                'slug' => 'color-vision',
                'name' => __('game.color_vision_name', [], $locale),
                'desc' => __('game.color_vision_tagline', [], $locale),
                'image' => 'assets/images/game/icons/color-vision.webp',
                'icon' => 'copy',
            ],
            [
                'topic' => 'shapes',
                'slug' => 'shapes',
                'name' => 'Shapes',
                'desc' => 'Find the shapes!',
                'image' => 'assets/images/game/icons/shapes.webp',
                'icon' => 'shapes',
            ],
            [
                'topic' => 'shapes',
                'slug' => 'shapes-bingo',
                'name' => 'Shape Bingo',
                'desc' => 'Dab the called shapes and shout Bingo!',
                'image' => 'assets/images/game/icons/shapes-bingo.webp',
                'icon' => 'grid',
            ],
            [
                'topic' => 'animals',
                'slug' => 'animals',
                'name' => 'Animals',
                'desc' => 'Name the animals!',
                'image' => 'assets/images/game/icons/animals.webp',
                'icon' => 'paw',
            ],
            [
                'topic' => 'animals',
                'slug' => 'animals-match',
                'name' => 'Animal Match',
                'desc' => 'Drag each animal onto its matching twin!',
                'image' => 'assets/images/game/icons/animals-match.webp',
                'icon' => 'copy',
            ],
        ];
    }

    /** Games that share a topic. */
    public static function gamesForTopic(string $topic): array
    {
        return array_values(array_filter(self::all(), fn (array $game) => $game['topic'] === $topic));
    }

    /** A single game by its slug, or null. */
    public static function game(string $slug): ?array
    {
        foreach (self::all() as $game) {
            if ($game['slug'] === $slug) {
                return $game;
            }
        }

        return null;
    }
}
