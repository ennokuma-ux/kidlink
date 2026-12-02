<?php

namespace App\Modules\Expert\Enums;

enum RecommendationStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Dismissed = 'dismissed';
    case Resolved = 'resolved';
}
