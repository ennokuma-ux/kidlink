<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChildModeAccountsRequest extends FormRequest
{
    // Validates the picker search and page number.
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:'.config('kidlink.ui.child_picker_query_limit')],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
