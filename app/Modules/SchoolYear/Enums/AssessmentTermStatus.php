<?php

namespace App\Modules\SchoolYear\Enums;

enum AssessmentTermStatus: string
{
    case Upcoming = 'upcoming';
    case InProgress = 'in_progress';
    case Closed = 'closed';

    // Maps the term's date-based state to its display tint.
    public function variant(): string
    {
        return match ($this) {
            self::Upcoming => 'violet',
            self::InProgress => 'info',
            self::Closed => 'success',
        };
    }
}
