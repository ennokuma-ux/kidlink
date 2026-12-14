<?php

namespace App\Modules\Attendance\Enums;

enum CorrectionStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    // Chooses a status tint for queue and summary badges.
    public function variant(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    // Labels the correction's current state.
    public function label(): string
    {
        return __('attendance.corrections.'.$this->value);
    }
}
