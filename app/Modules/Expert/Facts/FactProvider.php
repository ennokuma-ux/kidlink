<?php

namespace App\Modules\Expert\Facts;

use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

interface FactProvider
{
    // Returns fact sets keyed by student ID for the supplied enrollments.
    public function load(Collection $enrollments, SchoolYear $year, CarbonImmutable $today): array;
}
