<?php

namespace App\Modules\Eccd\Enums;

enum DueStatus: string
{
    case Due = 'due';
    case Overdue = 'overdue';
    case Current = 'current';
    case Complete = 'complete';
    case OutsideAge = 'outside_age';
    case MissingBirthDate = 'missing_birth_date';

    // Returns the localized assessment schedule state.
    public function label(): string
    {
        return __('eccd_checklist.due_status.'.$this->value);
    }
}
