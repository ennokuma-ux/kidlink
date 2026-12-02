<?php

namespace App\Modules\Notifications\Http\Requests;

use App\Modules\Notifications\Services\NotificationPreferences;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Notifications\DatabaseNotification;

class UpdateNotificationPreferencesRequest extends FormRequest
{
    // Limits preference changes to accounts with optional notifications.
    public function authorize(): bool
    {
        return $this->user()->can('preferences', DatabaseNotification::class);
    }

    // Rejects attempts to change mandatory or another role's preferences.
    public function rules(NotificationPreferences $preferences): array
    {
        return [
            'enabled' => ['required', 'array:'.implode(',', array_column($preferences->types($this->user()), 'value'))],
            'enabled.*' => ['required', 'boolean'],
        ];
    }
}
