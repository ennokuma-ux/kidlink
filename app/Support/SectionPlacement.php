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

        $months = AgeAtSchoolStart::months($birthday->toDateString(), $today->toDateString());
        foreach (self::ranges() as $section => $range) {
            if ($months >= $range['min'] && $months <= $range['max']) {
                return $section;
            }
        }

        return null;
    }
}
