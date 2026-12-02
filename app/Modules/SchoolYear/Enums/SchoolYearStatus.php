<?php

namespace App\Modules\SchoolYear\Enums;

enum SchoolYearStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Closed = 'closed';
}
