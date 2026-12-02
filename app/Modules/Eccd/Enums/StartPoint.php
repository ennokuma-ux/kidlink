<?php

namespace App\Modules\Eccd\Enums;

enum StartPoint: string
{
    case ItemOne = 'item_one';
    case OptionalStart = 'optional_start';

    // Returns the localized administration option.
    public function label(): string
    {
        return __('eccd_checklist.'.$this->value);
    }
}
