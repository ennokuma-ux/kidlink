<?php

namespace App\Games;

use App\Support\StageMap;
use InvalidArgumentException;
use JsonException;
use UnexpectedValueException;

final class GameLevels
{
    private array $games = [];
    private array $documents = [];

    // Reads a game's JSON once, including definitions shared across games.
    private function read(string $slug): array
    {
        if (isset($this->documents[$slug])) {
            return $this->documents[$slug];
        }

        $file = $this->path($slug);
        if (! is_readable($file)) {
            $this->invalid($file, 'file', 'expected a readable JSON file');
        }

        try {
            $data = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->invalid($file, 'JSON', $exception->getMessage());
        }

        if (! is_array($data)) {
            $this->invalid($file, 'JSON', 'expected an object');
        }

        return $this->documents[$slug] = $data;
    }

    // Locates a game definition in the configured data directory.
    private function path(string $slug): string
    {
        return ($this->directory ?? database_path('data/games'))."/{$slug}.json";
    }

    // Allows tests and tools to load definitions from a specific directory.
    public function __construct(private readonly ?string $directory = null) {}

    // Returns a cached definition for a registered game.
    public function game(string $slug): GameDefinition
    {
        if (! GameCatalog::game($slug)) {
            throw new InvalidArgumentException("Unknown game {$slug}.");
        }

        return $this->games[$slug] ??= $this->load($slug);
    }

    // Returns the validated settings for a numbered stage.
    public function level(string $slug, int $level): LevelSettings
    {
        return $this->game($slug)->levels[$level]
            ?? throw new InvalidArgumentException("Unknown level {$level} for {$slug}.");
    }

    // Returns the validated settings for the game's coach-led stage.
    public function practice(string $slug): PracticeSettings
    {
        return $this->game($slug)->practice;
    }

    // Reads and validates a complete definition before caching any of it.
    private function load(string $slug): GameDefinition
    {
        $file = $this->path($slug);
        $data = $this->read($slug);
        $colorGame = GameCatalog::game($slug)['topic'] === 'colors';
        $palette = $colorGame ? $this->read('colors') : [];
        $items = $colorGame ? ($palette['items'] ?? null) : ($data['items'] ?? null);

        foreach (['tiers', 'unlock', 'similar_items', 'levels', 'eccd_items', 'practice'] as $field) {
            if (! is_array($data[$field] ?? null)) {
                $this->invalid($file, $field, 'expected an array or object');
            }
        }

        if (! is_array($items)) {
            $this->invalid($file, 'items', 'expected an item catalogue');
        }

        if (! array_is_list($data['levels'])) {
            $this->invalid($file, 'levels', 'expected a list of consecutive levels');
        }

        $tierByLevel = $this->tiers($file, $data['tiers']);
        $minAccuracy = $data['unlock']['min_accuracy'] ?? config('kidlink.games.unlock_min_accuracy');
        $this->integer($file, 'unlock.min_accuracy', $minAccuracy, 1, 100);
        $this->validateItems($slug, $file, $items);
        $excludedPairs = $colorGame ? $this->excludedColorPairs($palette, $items) : [];

        foreach ($data['similar_items'] as $index => $group) {
            $this->itemKeys($file, "similar_items.{$index}", $group, $items, 2);
        }

        if ($data['eccd_items'] === []) {
            $this->invalid($file, 'eccd_items', 'expected at least one Record 2 reference');
        }
        foreach ($data['eccd_items'] as $index => $reference) {
            if (! is_string($reference['domain'] ?? null) || $reference['domain'] === '') {
                $this->invalid($file, "eccd_items.{$index}.domain", 'expected a domain key');
            }
            $this->integer($file, "eccd_items.{$index}.item", $reference['item'] ?? null, 1, 100);
        }

        $levels = [];
        foreach ($data['levels'] as $index => $row) {
            $level = $index + 1;
            $field = "levels.{$level}";
            if (! is_array($row) || ($row['level'] ?? null) !== $level || ! isset($tierByLevel[$level])) {
                $this->invalid($file, "{$field}.level", 'expected a consecutive level covered by a tier');
            }

            $this->validateStage($slug, $file, $field, $row, $items);
            if ($colorGame) {
                $this->validateColorPool($file, $field, $tierByLevel[$level], $row['item_pool'], $items, $excludedPairs);
            }
            $levels[$level] = new LevelSettings($level, $tierByLevel[$level], $row);
        }

        if (count($levels) !== count($tierByLevel)) {
            $this->invalid($file, 'levels.'.(count($levels) + 1), 'missing level');
        }

        $practice = $data['practice'];
        $this->validateStage($slug, $file, 'practice', $practice, $items);
        if ($colorGame) {
            $this->validateColorPool($file, 'practice', DifficultyTier::Easy, $practice['item_pool'], $items, $excludedPairs);
        }
        $this->integer($file, 'practice.rounds', $practice['rounds'], 2, 3);
        $this->integer($file, 'practice.guided_answers', $practice['guided_answers'] ?? null, 1, $practice['rounds'] * $practice['correct_per_round']);
        $this->translationKey($file, 'practice.content_key', $practice['content_key'] ?? null);

        return new GameDefinition(
            $levels,
            new PracticeSettings($practice['content_key'], $practice['guided_answers'], $practice),
            $minAccuracy,
            $items,
            $data['similar_items'],
            $data['eccd_items'],
        );
    }

    // Expands the three contiguous tier ranges into their level assignments.
    private function tiers(string $file, array $tiers): array
    {
        foreach (array_keys($tiers) as $tier) {
            if (! is_string($tier) || DifficultyTier::tryFrom($tier) === null) {
                $this->invalid($file, "tiers.{$tier}", 'unknown tier');
            }
        }

        $levels = [];
        foreach (DifficultyTier::cases() as $tier) {
            $field = "tiers.{$tier->value}";
            $range = $tiers[$tier->value] ?? null;
            if (! is_array($range) || ! array_is_list($range) || count($range) !== 2) {
                $this->invalid($file, $field, 'expected a first and last level');
            }

            [$first, $last] = $range;
            $this->integer($file, "{$field}.first", $first, count($levels) + 1, count($levels) + 1);
            $this->integer($file, "{$field}.last", $last, $first, count(StageMap::POSITIONS) - 1);

            foreach (range($first, $last) as $level) {
                $levels[$level] = $tier;
            }
        }

        return $levels;
    }

    // Checks the item attributes consumed by each game's question generator.
    private function validateItems(string $slug, string $file, array $items): void
    {
        if ($slug !== 'whats-missing' && $items === []) {
            $this->invalid($file, 'items', 'expected at least one item');
        }

        foreach ($items as $key => $item) {
            $field = "items.{$key}";
            if (! is_string($key) || ! preg_match('/^[a-zA-Z0-9-]+$/', $key) || ! is_array($item)) {
                $this->invalid($file, $field, 'expected a named item');
            }

            if (in_array($slug, ['colors', 'colors-sort', 'color-vision', 'letters', 'shapes', 'shapes-bingo'], true)) {
                $this->hex($file, "{$field}.hex", $item['hex'] ?? null);
            }

            if (in_array($slug, ['shapes', 'shapes-bingo'], true)) {
                if (! is_string($item['file'] ?? null) || ! preg_match('/^[a-zA-Z0-9-]+\.png$/', $item['file'])) {
                    $this->invalid($file, "{$field}.file", 'expected a shape image filename');
                }
                $this->integer($file, "{$field}.hue", $item['hue'] ?? null, 0, 360);
                $this->integer($file, "{$field}.scale_percent", $item['scale_percent'] ?? 100, 50, 100);
            }

            if (in_array($slug, ['animals', 'animals-match'], true)
                && (! is_string($item['icon'] ?? null) || ! preg_match('/^[a-z0-9-]+$/', $item['icon']))) {
                $this->invalid($file, "{$field}.icon", 'expected an animal icon name');
            }

            if ($slug === 'numbers' && (! is_string($item['file'] ?? null)
                || ! preg_match('~^assets/(icons|images/game/objects)/[a-z0-9-]+\.(webp|svg)$~', $item['file']))) {
                $this->invalid($file, "{$field}.file", 'expected a public counting image path');
            }
        }
    }

    // Validates each palette entry and the pairs that must stay on separate levels.
    private function excludedColorPairs(array $palette, array $items): array
    {
        $file = $this->path('colors');
        $patterns = [];
        foreach ($items as $key => $item) {
            if (! is_string($item['group'] ?? null) || ColorGroup::tryFrom($item['group']) === null) {
                $this->invalid($file, "items.{$key}.group", 'unknown color group');
            }
            $pattern = $item['pattern'] ?? null;
            if (! is_string($pattern) || ! preg_match('/^[a-z-]+$/D', $pattern) || isset($patterns[$pattern])) {
                $this->invalid($file, "items.{$key}.pattern", 'expected a distinct swatch pattern');
            }
            $patterns[$pattern] = true;
        }

        $pairs = $palette['excluded_pairs'] ?? null;
        if (! is_array($pairs) || ! array_is_list($pairs)) {
            $this->invalid($file, 'excluded_pairs', 'expected a list of color pairs');
        }
        foreach ($pairs as $index => $pair) {
            $this->itemKeys($file, "excluded_pairs.{$index}", $pair, $items, 2);
            if (count($pair) !== 2) {
                $this->invalid($file, "excluded_pairs.{$index}", 'expected two colors');
            }
        }

        return $pairs;
    }

    // Checks tier progression and prevents hard-to-distinguish colors from sharing a level.
    private function validateColorPool(string $file, string $field, DifficultyTier $tier, array $pool, array $items, array $excludedPairs): void
    {
        $groups = array_unique(array_column(array_intersect_key($items, array_flip($pool)), 'group'));
        $required = match ($tier) {
            DifficultyTier::Easy => [ColorGroup::Primary->value],
            DifficultyTier::Medium => [ColorGroup::Primary->value, ColorGroup::Secondary->value],
            DifficultyTier::Hard => array_column(ColorGroup::cases(), 'value'),
        };

        if (array_diff($groups, $required) || array_diff($required, $groups)) {
            $this->invalid($file, "{$field}.item_pool", 'unexpected color groups for the tier');
        }
        foreach ($excludedPairs as $pair) {
            if (! array_diff($pair, $pool)) {
                $this->invalid($file, "{$field}.item_pool", 'includes an excluded color pair');
            }
        }
    }

    // Checks the common fields and the relationships needed to build each round.
    private function validateStage(string $slug, string $file, string $field, array $row, array $items): void
    {
        foreach (['rounds' => [1, 20], 'choices' => [2, 16], 'correct_per_round' => [1, 16], 'distractors' => [1, 15], 'hint_after_seconds' => [1, 120]] as $key => [$min, $max]) {
            $this->integer($file, "{$field}.{$key}", $row[$key] ?? null, $min, $max);
        }

        foreach (['look_alike_distractors', 'mascot_clue'] as $key) {
            if (! is_bool($row[$key] ?? null)) {
                $this->invalid($file, "{$field}.{$key}", 'expected a boolean');
            }
        }

        foreach (['title_key', 'description_key'] as $key) {
            $this->translationKey($file, "{$field}.{$key}", $row[$key] ?? null);
        }

        $numeric = in_array($slug, ['numbers', 'whats-missing'], true);
        $board = in_array($slug, ['animals-match', 'colors-sort', 'shapes', 'shapes-bingo'], true);
        $this->itemKeys($file, "{$field}.item_pool", $row['item_pool'] ?? null, $items, $numeric ? 0 : 1);
        $this->itemKeys($file, "{$field}.focus_items", $row['focus_items'] ?? null, array_intersect_key($items, array_flip($row['item_pool'])));

        $choices = $row['choices'];
        $correct = $row['correct_per_round'];
        if ($row['distractors'] !== $choices - ($board ? 1 : $correct)) {
            $this->invalid($file, "{$field}.distractors", 'must match the number of incorrect choices');
        }

        if ($board && $slug !== 'shapes-bingo' && $correct !== $choices) {
            $this->invalid($file, "{$field}.correct_per_round", 'must match the number of destinations');
        }
        if (($numeric || in_array($slug, ['animals', 'shapes-bingo', 'color-vision'], true)) && $correct !== 1) {
            $this->invalid($file, "{$field}.correct_per_round", 'expected one answer per prompt');
        }

        if ($numeric) {
            $this->validateRange($slug, $file, $field, $row);
        } elseif (count($row['item_pool']) < $this->minimumPool($slug, $row)) {
            $this->invalid($file, "{$field}.item_pool", 'too few items for these choices');
        }

        if ($slug === 'shapes-bingo') {
            $this->integer($file, "{$field}.columns", $row['columns'] ?? null, 2, min($choices, 4));
            if ($row['rounds'] !== $choices || count($row['item_pool']) > $choices) {
                $this->invalid($file, "{$field}.rounds", 'expected one call per cell and space for each shape');
            }
        }
    }

    // Calculates the number of distinct items the generator needs.
    private function minimumPool(string $slug, array $row): int
    {
        return match ($slug) {
            'letters', 'shapes-bingo' => 2,
            'animals-match', 'colors-sort', 'shapes' => $row['choices'],
            default => $row['distractors'] + 1,
        };
    }

    // Validates number limits, including room for a sequence and its options.
    private function validateRange(string $slug, string $file, string $field, array $row): void
    {
        $this->integer($file, "{$field}.min_value", $row['min_value'] ?? null, 1, 20);
        $this->integer($file, "{$field}.max_value", $row['max_value'] ?? null, $row['min_value'], 20);
        $size = $row['max_value'] - $row['min_value'] + 1;
        $used = 1;

        if ($slug === 'whats-missing') {
            $this->integer($file, "{$field}.sequence_length", $row['sequence_length'] ?? null, 3, 10);
            $this->integer($file, "{$field}.sequence_step", $row['sequence_step'] ?? null, 1, 5);
            $used = $row['sequence_length'];
            if (($used - 1) * $row['sequence_step'] >= $size) {
                $this->invalid($file, "{$field}.sequence_length", 'sequence does not fit in the value range');
            }
        }

        if ($size - $used < $row['distractors']) {
            $this->invalid($file, "{$field}.max_value", 'value range has too few distractors');
        }
    }

    // Checks that unique item keys belong to their declared catalogue.
    private function itemKeys(string $file, string $field, mixed $keys, array $items, int $min = 0): void
    {
        if (! is_array($keys) || ! array_is_list($keys) || count($keys) < $min) {
            $this->invalid($file, $field, "expected a list of at least {$min} item keys");
        }

        $seen = [];
        foreach ($keys as $key) {
            if (! is_string($key) || ! array_key_exists($key, $items) || isset($seen[$key])) {
                $this->invalid($file, $field, 'unknown or duplicate item key');
            }

            $seen[$key] = true;
        }
    }

    // Checks the format used for color data.
    private function hex(string $file, string $field, mixed $value): void
    {
        if (! is_string($value) || ! preg_match('/^#[a-fA-F0-9]{6}$/', $value)) {
            $this->invalid($file, $field, 'expected a six-digit hex color');
        }
    }

    // Checks the format used for translation references.
    private function translationKey(string $file, string $field, mixed $value): void
    {
        if (! is_string($value) || ! preg_match('/^[a-z_]+(?:\.[a-z0-9_-]+)+$/', $value)) {
            $this->invalid($file, $field, 'expected a translation key');
        }
    }

    // Checks an integer without silently coercing JSON strings or decimals.
    private function integer(string $file, string $field, mixed $value, int $min, int $max): void
    {
        if (! is_int($value) || $value < $min || $value > $max) {
            $this->invalid($file, $field, "expected an integer from {$min} to {$max}");
        }
    }

    // Identifies the source and field when a designer enters invalid data.
    private function invalid(string $file, string $field, string $message): never
    {
        throw new UnexpectedValueException("{$file} [{$field}]: {$message}.");
    }
}
