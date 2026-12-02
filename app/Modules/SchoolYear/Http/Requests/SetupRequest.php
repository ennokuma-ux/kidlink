<?php

namespace App\Modules\SchoolYear\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class SetupRequest extends FormRequest
{
    protected const MAX_DATABASE_INTEGER = 2_147_483_647;

    // Supplies translations for setup form validation messages.
    public function messages(): array
    {
        return __('school_year.validation');
    }

    // Uses the form's translated labels when messages refer to a field.
    public function attributes(): array
    {
        return __('school_year.fields');
    }
}
