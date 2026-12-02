<?php

namespace App\Modules\Enrollment\Enums;

enum Participation: string
{
    case Cash = 'cash';
    case InKind = 'in_kind';
    case None = 'none';

    // Gives the recorded form of counterpart a localized label.
    public function label(): string
    {
        return __('enrollment.participation.'.$this->value);
    }
}
