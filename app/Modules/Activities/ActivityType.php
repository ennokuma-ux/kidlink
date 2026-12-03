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
}
