<?php

namespace App\Modules\Eccd\Enums;

enum DueStatus: string
{
    case Due = 'due';
    case Overdue = 'overdue';
    case Done = 'done';
    case NotYetOpen = 'not_yet_open';
    case NotEnrolled = 'not_enrolled';

    // Returns the localized assessment schedule state.
    public function label(): string
    {
        return __('eccd_terms.status.'.$this->value);
    }

    // Gives due, overdue, and completed terms a consistent token across staff pages.
    public function variant(): string
    {
        return match ($this) {
            self::Due => 'warning',
            self::Overdue => 'danger',
            self::Done => 'success',
            default => 'neutral',
        };
    }
}
