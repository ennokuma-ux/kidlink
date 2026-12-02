<?php

namespace App\Modules\Notifications\Policies;

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationType;
use Illuminate\Auth\Access\Response;
use Illuminate\Notifications\DatabaseNotification;

class NotificationPolicy
{
    // Returns a not-found response when an inbox entry belongs to another account.
    public function open(User $user, DatabaseNotification $item): Response
    {
        $ownsItem = $user->getMorphClass() === $item->notifiable_type && $user->id === (int) $item->notifiable_id;
        $allowedForChild = in_array($item->type, [
            NotificationType::AnnouncementPosted->notificationClass(), NotificationType::GameAssigned->notificationClass(),
        ], true);

        return $ownsItem && ($user->role !== 'student' || $allowedForChild) ? Response::allow() : Response::denyAsNotFound();
    }

    // Limits user-managed notification preferences to guardians and CDWs.
    public function preferences(User $user): bool
    {
        return in_array($user->role, ['parent', 'teacher'], true);
    }
}
