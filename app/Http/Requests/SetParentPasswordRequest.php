<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetParentPasswordRequest extends FormRequest
{
    // Validates the new permanent password and confirmation.
    public function rules(): array
    {
        return ['password' => ['required', 'string', 'min:'.config('kidlink.ui.password_min_length'), 'confirmed']];
    }

    // Labels password validation feedback in the selected language.
    public function messages(): array
    {
        return [
            'password.required' => __('hardening.new_password_required'),
            'password.min' => __('hardening.new_password_min'),
            'password.confirmed' => __('hardening.new_password_confirmation'),
        ];
    }
}
