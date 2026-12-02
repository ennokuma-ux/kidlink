<?php

namespace App\Modules\Notifications\Notifications;

use App\Modules\Notifications\Enums\NotificationType;

final class CorrectionReviewed extends DatabaseNotice
{
    // Identifies this notification in the inbox and delivery preferences.
    public function type(): NotificationType
    {
        return NotificationType::CorrectionReviewed;
    }
}
