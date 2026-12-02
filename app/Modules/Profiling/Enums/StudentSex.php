<?php

namespace App\Modules\Profiling\Enums;

enum StudentSex: string
{
    case Female = 'Female';
    case Male = 'Male';

    // Returns the translated label used by the child account form.
    public function label(): string
    {
        return __('teacher.'.strtolower($this->value));
    }
}
