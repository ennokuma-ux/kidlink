<?php

namespace App\Modules\Eccd\Http\Requests;

class BrowseEccdRequest extends EccdRequest
{
    // Validates search and child selection before the role-scoped query.
    public function rules(): array
    {
        return [
            'student_id' => ['nullable', 'integer', 'min:1'],
            'child_id' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:'.config('kidlink.eccd.max_detail_length')],
        ];
    }
}
