<?php

namespace App\Modules\Eccd\Enums;

enum ItemSection: string
{
    case Infant = 'infant';
    case Optional = 'optional_start';

    // Returns the localized heading of the printed item section.
    public function label(): string
    {
        return __('eccd_checklist.'.$this->value);
    }
}
