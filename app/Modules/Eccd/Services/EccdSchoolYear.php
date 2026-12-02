<?php

namespace App\Modules\Eccd\Services;

use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class EccdSchoolYear
{
    // Reuses the active school year lookup used across KidLink.
    public function __construct(private ActiveSchoolYear $activeSchoolYear) {}

    // Rejects test dates outside the active year's elapsed dates.
    public function validateDate(CarbonImmutable $date, ?SchoolYear $year): void
    {
        if ($year === null || ! $year->containsDate($date->toDateString())
            || $date->gt(CarbonImmutable::today())) {
            throw ValidationException::withMessages(['tested_on' => __('eccd_checklist.errors.test_date')]);
        }
    }

    // Keeps the year active for the whole transaction without serializing unrelated assessments.
    public function lock(?int $expectedId = null): SchoolYear
    {
        $active = $this->activeSchoolYear->get();
        $year = $active ? SchoolYear::query()->sharedLock()->find($active->id) : null;

        if ($year?->status !== SchoolYearStatus::Active || ($expectedId !== null && $year->id !== $expectedId)) {
            throw ValidationException::withMessages(['school_year' => __('eccd_checklist.errors.active_year')]);
        }

        return $year;
    }
}
