<?php

namespace App\Support;

/**
 * Shared layout for every game's level map.
 *
 * The Practice and level buttons sit along the road. Positions are percentages of the
 * 1200x700 map, matching the SVG viewBox.
 */
class StageMap
{
    /** Road geometry in the 1200x700 viewBox (starts at Practice, ends at level 8). */
    public const PATH = 'M 290 475 C 210 496, 107 437, 110.3 314.2 C 120.9 245.3, 111 179.6, 210 140 C 350 80, 420 160, 450 280 C 490 370, 390 440, 500 460 C 620 480, 680 410, 630 260 C 590 130, 720 120, 830 140';

    /** Level button centres, as [left %, top %]. */
    public const POSITIONS = [
        0 => [24.17, 67.86],
        1 => [9.19, 44.89],
        2 => [16.02, 21.14],
        3 => [31.41, 20.97],
        4 => [38.31, 45.67],
        5 => [43.48, 66.10],
        6 => [53.97, 50.22],
        7 => [53.53, 23.39],
        8 => [69.17, 20.00],
    ];

    // Places Practice and scored levels on the shared road.
    public static function levels(string $game, int $currentLevel, array $settings): array
    {
        $prefix = 'student.games.'.$game.'.';
        $levels = [[
            'number' => 0,
            'tier' => null,
            'unlocked' => true,
            'completed' => $currentLevel > 0,
            'current' => $currentLevel === 0,
            'left' => self::POSITIONS[0][0].'%',
            'top' => self::POSITIONS[0][1].'%',
            'route' => route($prefix.'practice'),
        ]];

        foreach ($settings as $level) {
            $number = $level->level;
            [$left, $top] = self::POSITIONS[$number];
            $levels[] = [
                'number' => $number,
                'tier' => $level->tier,
                'unlocked' => $number <= $currentLevel,
                'completed' => $number < $currentLevel,
                'current' => $number === $currentLevel,
                'left' => $left.'%',
                'top' => $top.'%',
                'route' => route($prefix.'play', ['level' => $number]),
            ];
        }

        return $levels;
    }
}
