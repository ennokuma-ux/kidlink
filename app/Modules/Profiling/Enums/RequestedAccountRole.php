<?php

namespace App\Modules\Profiling\Enums;

enum RequestedAccountRole: string
{
    case Parent = 'parent';
    case Child = 'student';
}
