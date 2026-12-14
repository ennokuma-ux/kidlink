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
                'name' => __('game_assignments.catalog.letters.name', [], $locale),
                'desc' => __('game_assignments.catalog.letters.description', [], $locale),
                'image' => 'assets/images/game/icons/letters.webp',
                'icon' => 'abc',
            ],
            [
                'topic' => 'numbers',
                'slug' => 'numbers',
                'name' => __('game_assignments.catalog.numbers.name', [], $locale),
                'desc' => __('game_assignments.catalog.numbers.description', [], $locale),
                'image' => 'assets/images/game/icons/numbers.webp',
                'icon' => 'calculator',
            ],
            [
                'topic' => 'numbers',
                'slug' => 'whats-missing',
                'name' => __('game_assignments.catalog.whats-missing.name', [], $locale),
                'desc' => __('game_assignments.catalog.whats-missing.description', [], $locale),
                'image' => 'assets/images/game/icons/whats-missing.webp',
                'icon' => 'lightbulb',
            ],
            [
                'topic' => 'colors',
                'slug' => 'colors',
                'name' => __('game_assignments.catalog.colors.name', [], $locale),
                'desc' => __('game_assignments.catalog.colors.description', [], $locale),
                'image' => 'assets/images/game/icons/colors.webp',
                'icon' => 'color-palette',
            ],
            [
                'topic' => 'colors',
                'slug' => 'colors-sort',
                'name' => __('game_assignments.catalog.colors-sort.name', [], $locale),
                'desc' => __('game_assignments.catalog.colors-sort.description', [], $locale),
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
                'name' => __('game_assignments.catalog.shapes.name', [], $locale),
                'desc' => __('game_assignments.catalog.shapes.description', [], $locale),
                'image' => 'assets/images/game/icons/shapes.webp',
                'icon' => 'shapes',
            ],
            [
                'topic' => 'shapes',
                'slug' => 'shapes-bingo',
                'name' => __('game_assignments.catalog.shapes-bingo.name', [], $locale),
                'desc' => __('game_assignments.catalog.shapes-bingo.description', [], $locale),
                'image' => 'assets/images/game/icons/shapes-bingo.webp',
                'icon' => 'grid',
            ],
            [
                'topic' => 'animals',
                'slug' => 'animals',
                'name' => __('game_assignments.catalog.animals.name', [], $locale),
                'desc' => __('game_assignments.catalog.animals.description', [], $locale),
                'image' => 'assets/images/game/icons/animals.webp',
                'icon' => 'paw',
            ],
            [
                'topic' => 'animals',
                'slug' => 'animals-match',
                'name' => __('game_assignments.catalog.animals-match.name', [], $locale),
                'desc' => __('game_assignments.catalog.animals-match.description', [], $locale),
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

    // Uses the Child Mode display title where the team supplied one.
    public static function childTitle(array $game): string
    {
        return trans('child_game.titles')[$game['slug']] ?? $game['name'];
    }
}
