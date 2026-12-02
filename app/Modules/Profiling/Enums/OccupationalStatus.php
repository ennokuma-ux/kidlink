<?php

namespace App\Modules\Profiling\Enums;

enum OccupationalStatus: string
{
    case Employed = 'employed';
    case Unemployed = 'unemployed';
    case Retired = 'retired';
    case OverseasWorker = 'ofw';
    case Other = 'other';

    // Returns the localized occupational status label.
    public function label(): string
    {
        return __('profiling.occupational_statuses.'.$this->value);
    }
}
