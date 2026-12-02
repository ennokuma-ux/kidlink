<?php

namespace App\Modules\Profiling\Enums;

enum AccountRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
