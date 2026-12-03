<?php

namespace App\Modules\Notifications\Notifications;

use App\Modules\Notifications\Enums\NotificationType;

final class InterventionShared extends DatabaseNotice
{
    // Identifies the notice used by the Phase 7 inbox.
    public function type(): NotificationType
    {
        return NotificationType::InterventionShared;
    }
}
