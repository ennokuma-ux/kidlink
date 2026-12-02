<?php

namespace App\Modules\Notifications\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NotificationFilterRequest extends FormRequest
{
    // Validates the inbox's unread filter.
    public function rules(): array
    {
        return ['unread' => ['nullable', 'boolean']];
    }
}
