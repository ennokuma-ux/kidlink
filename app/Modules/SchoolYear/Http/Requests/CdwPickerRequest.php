<?php

namespace App\Modules\SchoolYear\Http\Requests;

class CdwPickerRequest extends SetupRequest
{
    // Validates the optional search text and page for the CDW picker.
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
