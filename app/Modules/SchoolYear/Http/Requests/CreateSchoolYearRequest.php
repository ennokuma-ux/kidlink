<?php

namespace App\Modules\SchoolYear\Http\Requests;

class CreateSchoolYearRequest extends SetupRequest
{
    // Validates the label and ISO dates submitted for a draft.
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'size:9'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
