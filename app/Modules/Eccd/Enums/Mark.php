<?php

namespace App\Modules\Eccd\Enums;

enum Mark: string
{
    case Present = 'present';
    case Absent = 'absent';
    case NotAdministered = 'not_administered';
    case CreditedSkip = 'credited_skip';

    // Returns the localized response, including automatically resolved items.
    public function label(): string
    {
        return __('eccd_checklist.'.$this->value);
    }

    // Prints the booklet's check or hyphen with an indicator for a credited skip.
    public function symbol(): string
    {
        return match ($this) {
            self::Present => '✓',
            self::Absent => '-',
            self::CreditedSkip => '✓*',
            self::NotAdministered => '',
        };
    }
}
