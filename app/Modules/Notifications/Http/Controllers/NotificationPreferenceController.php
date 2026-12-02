<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notifications\Http\Requests\UpdateNotificationPreferencesRequest;
use App\Modules\Notifications\Services\NotificationPreferences;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;

class NotificationPreferenceController
{
    // Shows the account's optional settings with any saved overrides.
    public function edit(Request $request, NotificationPreferences $preferences): View
    {
        Gate::authorize('preferences', DatabaseNotification::class);
        $user = $request->user();

        return view('notifications.settings', [
            'types' => $preferences->types($user), 'values' => $preferences->values($user),
        ]);
    }

    // Saves validated preferences for the signed-in user.
    public function update(UpdateNotificationPreferencesRequest $request, NotificationPreferences $preferences): RedirectResponse
    {
        $preferences->save($request->user(), $request->validated('enabled'));

        return to_route('notifications.settings.edit')->with('status', __('notifications.saved'));
    }
}
