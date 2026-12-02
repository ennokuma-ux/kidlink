<?php

namespace App\Modules\Eccd\Enums;

enum Instrument: string
{
    case RecordOne = 'record-1';
    case RecordTwo = 'record-2';

    // Returns the short localized title of the official booklet.
    public function label(): string
    {
        return __('eccd_checklist.'.str_replace('-', '_', $this->value));
    }
}
