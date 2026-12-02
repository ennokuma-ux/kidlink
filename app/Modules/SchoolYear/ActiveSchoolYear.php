<?php

namespace App\Modules\SchoolYear;

use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;

class ActiveSchoolYear
{
    // Looks up the active year once and stores the result on the current request.
    public function get(): ?SchoolYear
    {
        $attributes = request()->attributes;

        if (! $attributes->has(self::class)) {
            $attributes->set(self::class, SchoolYear::query()->where('status', SchoolYearStatus::Active->value)->first());
        }

        return $attributes->get(self::class);
    }
}
