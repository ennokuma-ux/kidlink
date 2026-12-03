<?php

namespace App\Modules\Attendance\Enums;

enum AttendanceStatus: string
{
    case Present = 'Present';
    case Late = 'Late';
    case Absent = 'Absent';
    case Excused = 'Excused';

    // Gives the recorded status a localized label.
    public function label(): string
    {
        return __('attendance.marks.'.$this->value);
    }

    // Maps the four marks to the shared attendance colors.
    public function appearance(): string
    {
        return 'kl-attendance-'.strtolower($this->value);
    }

    // Supplies the theme token used when drawing status colors on a canvas.
    public function colorToken(): string
    {
        return \App\Support\RecordColors::token('attendance', $this->value);
    }

    // Identifies each status visually alongside its text label.
    public function icon(): string
    {
        return match ($this) {
            self::Present => 'checkmark',
            self::Late => 'calendar',
            self::Absent => 'close-circle',
            self::Excused => 'clipboard',
        };
    }
}
