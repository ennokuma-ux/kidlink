<?php

namespace App\Modules\Enrollment\Enums;

enum Eligibility: string
{
    case Eligible = 'eligible';
    case BelowRange = 'below_range';
    case AboveRange = 'above_range';

    // Gives the current record's eligibility a localized label.
    public function label(): string
    {
        return __('enrollment.eligibility.'.$this->value);
    }
}
