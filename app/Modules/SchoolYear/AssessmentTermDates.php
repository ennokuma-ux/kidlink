<?php

namespace App\Modules\SchoolYear;

use Carbon\CarbonImmutable;

final class AssessmentTermDates
{
    public const COUNT = 3;

    // Splits the inclusive school year into three consecutive intervals.
    public static function defaults(string $startsOn, string $endsOn): array
    {
        $start = CarbonImmutable::parse($startsOn);
        $days = (int) $start->diffInDays(CarbonImmutable::parse($endsOn)) + 1;
        if ($days < self::COUNT) {
            return [];
        }

        $terms = [];
        for ($index = 0; $index < self::COUNT; $index++) {
            $terms[] = [
                'number' => $index + 1,
                'starts_on' => $start->addDays(intdiv($index * $days, self::COUNT))->toDateString(),
                'ends_on' => $start->addDays(intdiv(($index + 1) * $days, self::COUNT) - 1)->toDateString(),
            ];
        }

        return $terms;
    }
}
