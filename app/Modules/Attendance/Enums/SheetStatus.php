<?php

namespace App\Modules\Attendance\Enums;

enum SheetStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';

    // Labels the sheet's current state.
    public function label(): string
    {
        return __('attendance.sheets.'.$this->value);
    }
}
