<?php

namespace App\Modules\Eccd\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final readonly class AssessmentAge
{
    // Holds the year, month and day columns from the booklet's subtraction.
    public function __construct(public int $years, public int $months, public int $days) {}

    // Borrows 30 days and 12 months as needed without rounding the result.
    public static function between(DateTimeInterface $born, DateTimeInterface $tested): self
    {
        $years = (int) $tested->format('Y') - (int) $born->format('Y');
        $months = (int) $tested->format('n') - (int) $born->format('n');
        $days = (int) $tested->format('j') - (int) $born->format('j');

        if ($days < 0) {
            $days += 30;
            $months--;
        }

        if ($months < 0) {
            $months += 12;
            $years--;
        }

        return new self($years, $months, $days);
    }

    // Returns the completed months used for booklet selection and scoring.
    public function totalMonths(): int
    {
        return $this->years * 12 + $this->months;
    }

    // Finds the first test day at a given age, including months shorter than the birth day.
    public static function reachesMonths(DateTimeInterface $born, int $months): CarbonImmutable
    {
        $born = CarbonImmutable::instance($born)->startOfDay();
        $date = $born->addMonthsNoOverflow($months);

        return self::between($born, $date)->totalMonths() < $months ? $date->addDay() : $date;
    }
}
