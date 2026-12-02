<?php

namespace App\Modules\Notifications\Actions;

use App\Models\User;
use App\Modules\Notifications\Services\NotificationDestination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class OpenNotification
{
    // Receives the current destination access rules.
    public function __construct(private NotificationDestination $destinations) {}

    // Marks the owner's entry read and opens its destination if still available.
    public function execute(User $user, string $id): RedirectResponse
    {
        $item = $user->notifications()->findOrFail($id);
        Gate::forUser($user)->authorize('open', $item);
        $item->markAsRead();

        $destination = $this->destinations->path($user, $item);
        if ($destination === null) {
            return to_route('notifications.index')->with('status', __('notifications.unavailable'));
        }

        return redirect()->to($destination);
    }
}
