<?php

namespace App\Modules\Enrollment\Enums;

enum Breastfeeding: string
{
    case None = 'none';
    case Exclusive = 'exclusive';
    case Mixed = 'mixed';

    // Gives the recorded feeding method a localized label.
    public function label(): string
    {
        return __('enrollment.breastfeeding.'.$this->value);
    }
}
