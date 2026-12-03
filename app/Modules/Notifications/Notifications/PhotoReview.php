<?php

namespace App\Modules\Notifications\Notifications;

use App\Modules\Notifications\Enums\NotificationType;

final class PhotoReview extends DatabaseNotice
{
    // Identifies the notice used by the Phase 7 inbox.
    public function type(): NotificationType
    {
        return NotificationType::PhotoReview;
    }
}
