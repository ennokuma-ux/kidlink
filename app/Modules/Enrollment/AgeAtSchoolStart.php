<?php

namespace App\Modules\Enrollment;

use App\Modules\Enrollment\Enums\Eligibility;
use Carbon\CarbonImmutable;

class AgeAtSchoolStart
{
    // Counts complete calendar months as of the first day of the school year.
    public static function months(string $birthDate, string $startsOn): int
    {
        $birth = CarbonImmutable::parse($birthDate);
        $start = CarbonImmutable::parse($startsOn);
        $months = ($start->year - $birth->year) * CarbonImmutable::MONTHS_PER_YEAR + $start->month - $birth->month;

        return max(0, $months - (int) ($start->day < $birth->day));
    }

    // Compares age at the start of the year with the center's inclusive limits.
    public static function eligibility(string $birthDate, string $startsOn, int $minimum, int $maximum): Eligibility
    {
        $months = self::months($birthDate, $startsOn);

        return match (true) {
            CarbonImmutable::parse($birthDate)->startOfDay()->gt(CarbonImmutable::parse($startsOn)->startOfDay()),
            $months < $minimum => Eligibility::BelowRange,
            $months > $maximum => Eligibility::AboveRange,
            default => Eligibility::Eligible,
        };
    }
}
