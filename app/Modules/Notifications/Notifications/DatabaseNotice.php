<?php

namespace App\Modules\Notifications\Notifications;

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationType;
use Illuminate\Notifications\Notification;

abstract class DatabaseNotice extends Notification
{
    // Defines the variables and destination used by the localized inbox.
    public function __construct(
        public readonly array $parameters,
        public readonly string $route,
        public readonly array $routeParameters,
        public readonly string $icon,
        public readonly ?string $subjectType,
        public readonly string|int|null $subjectId,
        public readonly string $deliveryKey,
    ) {}

    // Returns the concrete notification type.
    abstract public function type(): NotificationType;

    // Uses Laravel's database notification channel.
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    // Supplies the database payload without translating it at delivery time.
    public function toDatabase(?User $notifiable = null): array
    {
        return [
            'type' => $this->type()->value,
            'message_key' => $this->messageKey(),
            'parameters' => $this->parameters,
            'icon' => $this->icon,
            'route' => $this->route,
            'route_parameters' => $this->routeParameters,
        ];
    }

    // Returns the inbox message key for this notification.
    protected function messageKey(): string
    {
        return 'notifications.messages.'.$this->type()->value;
    }
}
