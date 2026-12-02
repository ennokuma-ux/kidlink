<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExitChildModeRequest extends FormRequest
{
    protected $redirectRoute = 'child-mode.exit-form';

    // Requires the adult's password before processing an exit attempt.
    public function rules(): array
    {
        return ['password' => ['required', 'string']];
    }

    // Returns a generic prompt for an empty password.
    public function messages(): array
    {
        return ['password.required' => __('hardening.exit_password_required')];
    }
}
