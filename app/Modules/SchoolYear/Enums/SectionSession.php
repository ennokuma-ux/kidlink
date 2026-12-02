<?php

namespace App\Modules\SchoolYear\Enums;

enum SectionSession: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case WholeDay = 'whole_day';

    // Returns the localized session label used by school year and intake forms.
    public function label(): string
    {
        return __('school_year.sessions.'.$this->value);
    }
}
