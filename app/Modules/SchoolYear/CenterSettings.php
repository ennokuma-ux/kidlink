<?php

namespace App\Modules\SchoolYear;

use App\Modules\SchoolYear\Models\CenterSetting;

class CenterSettings
{
    // Merges stored values with defaults, optionally locking the rows for an edit.
    public function values(bool $lock = false): array
    {
        $query = CenterSetting::query()->orderBy('key');

        if ($lock) {
            $query->lockForUpdate();
        }

        return array_replace(config('kidlink.center.defaults'), $query->pluck('value', 'key')->all());
    }

    // Reports whether a Super Admin has saved the center settings.
    public function hasBeenReviewed(): bool
    {
        return CenterSetting::query()->whereNotNull('updated_by')->exists();
    }

    // Returns the enrollment age range from the values maintained in Center Settings.
    public function enrollmentAgeRangeMonths(?array $settings = null): array
    {
        $settings ??= $this->values();
        $range = $settings['enrollment_age_range_months'] ?? null;

        return [
            (int) ($range['min'] ?? $range[0] ?? $settings['enrollment_age_min_months']),
            (int) ($range['max'] ?? $range[1] ?? $settings['enrollment_age_max_months']),
        ];
    }
}
