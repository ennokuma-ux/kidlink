<?php

namespace App\Modules\Profiling\Enums;

enum GuardianRelationship: string
{
    case Father = 'father';
    case Mother = 'mother';
    case Guardian = 'guardian';
    case Grandparent = 'grandparent';
    case Other = 'other';

    // Returns the localized relationship label.
    public function label(): string
    {
        return __('profiling.relationships.'.$this->value);
    }
}
