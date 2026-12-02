<?php

namespace App\Modules\SchoolYear\Enums;

enum CalendarDayType: string
{
    case Holiday = 'holiday';
    case NoClass = 'no_class';
    case Event = 'event';
}
