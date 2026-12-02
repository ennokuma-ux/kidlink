<?php

namespace App\Modules\Profiling\Enums;

enum AccountsTab: string
{
    case Students = 'students';
    case Parents = 'parents';
    case Archived = 'archived';
    case Requests = 'requests';
}
