<?php

namespace App\Modules\SchoolYear\Enums;

enum SectionSession: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case WholeDay = 'whole_day';
}
