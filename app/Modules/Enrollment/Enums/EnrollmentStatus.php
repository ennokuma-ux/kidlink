<?php

namespace App\Modules\Enrollment\Enums;

enum EnrollmentStatus: string
{
    case Continuing = 'continuing';
    case DroppedOut = 'dropped_out';
    case Graduated = 'graduated';
    case Transferred = 'transferred';

    // Gives the school-year status a localized label.
    public function label(): string
    {
        return __('enrollment.statuses.'.$this->value);
    }

    // Identifies outcomes that require the worker to record a reason.
    public function requiresReason(): bool
    {
        return in_array($this, [self::DroppedOut, self::Transferred], true);
    }
}
