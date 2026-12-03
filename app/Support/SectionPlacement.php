<?php

namespace App\Support;

use App\Modules\Enrollment\AgeAtSchoolStart;
use Carbon\Carbon;

class SectionPlacement
{
    // Reads the inclusive calendar-month ranges for the standard age groups.
    public static function ranges(): array
    {
        return config('kidlink.age_groups.sections');
    }

    // Localizes a section's actual inclusive month bounds.
    public static function ageLabel(int $min, int $max): string
    {
        $group = self::groupFor($min, $max);

        return $group === null ? __('age_groups.month_range', ['min' => $min, 'max' => $max])
            : __('age_groups.'.self::ranges()[$group]['label']);
    }

    // Finds the configured age group whose bounds equal the given bounds.
    public static function groupFor(int $min, int $max): ?string
    {
        foreach (self::ranges() as $key => $range) {
            if ($range['min'] === $min && $range['max'] === $max) {
                return $key;
            }
        }

        return null;
    }

    // Converts inclusive calendar ages to lower-inclusive and upper-exclusive birth dates.
    public static function birthDates(int $min, int $max, Carbon $today): array
    {
        return [
            $today->copy()->subMonthsNoOverflow($max + 1)->addDay()->toDateString(),
            $today->copy()->subMonthsNoOverflow($min)->addDay()->toDateString(),
        ];
    }

    // Finds the matching age group for a valid birth date.
    public static function forDateOfBirth(Carbon|string|null $dateOfBirth): ?string
    {
        if (! $dateOfBirth) {
            return null;
        }

        try {
            $birthday = Carbon::parse($dateOfBirth)->startOfDay();
            $today = today();
        } catch (\Carbon\Exceptions\InvalidFormatException) {
            return null;
        }

        if ($birthday->gt($today)) {
            return null;
        }

        return self::forMonths(AgeAtSchoolStart::months($birthday->toDateString(), $today->toDateString()));
    }

    // Identifies the configured age group containing a whole month age.
    public static function forMonths(int $months): ?string
    {
        foreach (self::ranges() as $section => $range) {
            if ($months >= $range['min'] && $months <= $range['max']) {
                return $section;
            }
        }

        return null;
    }
}
