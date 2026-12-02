<?php

namespace App\Modules\Attendance\Enums;

enum CorrectionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    // Labels the correction's current state.
    public function label(): string
    {
        return __('attendance.corrections.'.$this->value);
    }
}
