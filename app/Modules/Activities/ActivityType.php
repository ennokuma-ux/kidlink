<?php

namespace App\Modules\Activities;

enum ActivityType: string
{
    case Lesson = 'Lesson';
    case Craft = 'Craft';
    case Music = 'Music';
    case Story = 'Story';
    case Movement = 'Movement';

    // Displays the localized activity type.
    public function label(): string
    {
        return __('teacher.type_'.strtolower($this->value));
    }

    // Maps each planner activity type to a semantic theme tint.
    public function variant(): string
    {
        return match ($this) {
            self::Lesson => 'info',
            self::Craft => 'danger',
            self::Music => 'warning',
            self::Story => 'violet',
            self::Movement => 'success',
        };
    }
}
