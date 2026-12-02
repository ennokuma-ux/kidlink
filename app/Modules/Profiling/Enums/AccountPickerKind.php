<?php

namespace App\Modules\Profiling\Enums;

enum AccountPickerKind: string
{
    case Children = 'children';
    case Parents = 'parents';
    case Cdws = 'cdws';
}
