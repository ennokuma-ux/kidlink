<?php

namespace App\Support\Navigation;

use App\Models\User;
use App\Modules\Notifications\Services\NotificationInbox;

final class UnreadAnnouncements implements BadgeResolver
{
    // Uses the inbox's announcement read state and visibility.
    public function __construct(private NotificationInbox $inbox) {}

    // Counts active announcements the parent can see and has not read.
    public function count(User $user): int
    {
        return $user->role === 'parent' ? $this->inbox->unreadAnnouncementCount($user) : 0;
    }
}
