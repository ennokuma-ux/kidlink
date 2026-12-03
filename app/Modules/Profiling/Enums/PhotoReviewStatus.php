<?php

namespace App\Modules\Profiling\Enums;

enum PhotoReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
