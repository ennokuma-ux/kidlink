<?php

namespace App\Modules\Expert\Enums;

enum RecommendationStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case FollowedUp = 'followed_up';
    case Dismissed = 'dismissed';
    case Resolved = 'resolved';
}
