<?php

namespace App\Games;

final readonly class GameDefinition
{
    // Holds a game's validated stages, catalogue items, and progression rule.
    public function __construct(
        public array $levels,
        public PracticeSettings $practice,
        public int $minAccuracy,
        public array $items,
        public array $similarItems,
        public array $eccdItems,
    ) {}

    // Samples candidates, prioritizing similarities to the target when enabled.
    public function distractors(StageSettings $stage, string|int $target, array $candidates): array
    {
        shuffle($candidates);

        if ($stage->lookAlikeDistractors && is_int($target)) {
            // Orders number options by distance, preserving shuffled ties.
            usort($candidates, fn (int $left, int $right): int => abs($left - $target) <=> abs($right - $target));
        } elseif ($stage->lookAlikeDistractors) {
            $near = $this->similarTo($target);
            $candidates = array_merge(array_intersect($candidates, $near), array_diff($candidates, $near));
        }

        return array_slice($candidates, 0, $stage->distractors);
    }

    // Picks distinct board items, favoring similar options and new material.
    public function boardItems(StageSettings $stage): array
    {
        $pool = $stage->itemPool;
        $focus = $stage->focusItems;
        shuffle($pool);
        shuffle($focus);

        $anchor = $focus[0] ?? $pool[0];
        $near = $stage->lookAlikeDistractors ? array_intersect($pool, $this->similarTo($anchor)) : [];
        if ($stage->lookAlikeDistractors && count($near) < 2) {
            foreach ($pool as $candidate) {
                $similar = array_intersect($pool, $this->similarTo($candidate));
                if (count($similar) > 1) {
                    $near = $similar;
                    break;
                }
            }
        }
        $items = array_values(array_unique(array_merge([$anchor], array_intersect($pool, $near), $focus, $pool)));

        return array_slice($items, 0, $stage->choices);
    }

    // Finds all items grouped with the given target.
    private function similarTo(string $target): array
    {
        $near = [];
        foreach ($this->similarItems as $group) {
            if (in_array($target, $group, true)) {
                $near = array_merge($near, $group);
            }
        }

        return $near;
    }
}
