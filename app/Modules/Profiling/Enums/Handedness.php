<?php

namespace App\Modules\Profiling\Enums;

enum Handedness: string
{
    case Right = 'Right';
    case Left = 'Left';
    case Both = 'Both';
    case NotEstablished = 'Not yet established';

    // Returns the existing localized label for the recorded handedness.
    public function label(): string
    {
        return __('student.'.match ($this) {
            self::Right => 'hand_right',
            self::Left => 'hand_left',
            self::Both => 'hand_both',
            self::NotEstablished => 'hand_not_established',
        });
    }
}
