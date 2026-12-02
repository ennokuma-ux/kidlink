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
}
