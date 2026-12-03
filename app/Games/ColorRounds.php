<?php

namespace App\Games;

final class ColorRounds
{
    // Builds matching rounds with the same answer count used by the server.
    public static function matches(GameDefinition $game, StageSettings $stage, bool $helper): array
    {
        $swatches = self::swatches($game, $stage, $helper);
        $rounds = [];

        for ($index = 0; $index < $stage->rounds; $index++) {
            $pool = $stage->focusItems !== [] && $index % 2 === 0 ? $stage->focusItems : $stage->itemPool;
            $target = $pool[array_rand($pool)];
            $wrong = $game->distractors($stage, $target, array_diff($stage->itemPool, [$target]));
            $keys = array_merge(array_fill(0, $stage->correctPerRound, $target), $wrong);
            shuffle($keys);

            $circles = [];
            foreach ($keys as $key) {
                $circles[] = $swatches[$key] + ['isMatch' => $key === $target];
            }

            $rounds[] = [
                'target' => $target,
                'targetName' => $swatches[$target]['name'],
                'targetHex' => $swatches[$target]['hex'],
                'targetSwatch' => $swatches[$target],
                'matchesNeeded' => $stage->correctPerRound,
                'circles' => $circles,
            ];
        }

        return $rounds;
    }

    // Builds a paint drop and an independently shuffled destination for each board color.
    public static function sort(GameDefinition $game, StageSettings $stage, bool $helper): array
    {
        $swatches = self::swatches($game, $stage, $helper);
        $rounds = [];

        for ($index = 0; $index < $stage->rounds; $index++) {
            $buckets = [];
            foreach ($game->boardItems($stage) as $key) {
                $buckets[] = $swatches[$key];
            }
            shuffle($buckets);
            $tray = $buckets;
            shuffle($tray);
            $rounds[] = ['buckets' => $buckets, 'tray' => $tray];
        }

        return $rounds;
    }

    // Localizes the swatches and includes their visual patterns when the helper is enabled.
    private static function swatches(GameDefinition $game, StageSettings $stage, bool $helper): array
    {
        $swatches = [];
        foreach ($stage->itemPool as $key) {
            $item = $game->items[$key];
            $swatches[$key] = ['type' => $key, 'name' => __("colors.names.{$key}"), 'hex' => $item['hex']];
            if ($helper) {
                $swatches[$key]['pattern'] = $item['pattern'];
            }
        }

        return $swatches;
    }
}
