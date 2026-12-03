<?php

namespace App\Modules\Notifications\Notifications;

use App\Modules\Notifications\Enums\NotificationType;

final class EccdDue extends DatabaseNotice
{
    // Identifies this notification in the inbox and delivery preferences.
    public function type(): NotificationType
    {
        return NotificationType::EccdDue;
    }

    // Uses the term deadline message when the reminder carries term information.
    protected function messageKey(): string
    {
        return isset($this->parameters['term']) ? 'eccd_terms.reminders.due' : parent::messageKey();
    }
}
