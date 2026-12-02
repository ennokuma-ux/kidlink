<?php

namespace App\Modules\Notifications\Enums;

enum AnnouncementAudience: string
{
    case Everyone = 'everyone';
    case Staff = 'staff';
    case Families = 'families';
    case Section = 'section';
}
