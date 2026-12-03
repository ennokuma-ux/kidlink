<?php

namespace App\Modules\Activities;

enum ActivityTarget: string
{
    case Section = 'section';
    case Individual = 'individual';
}
