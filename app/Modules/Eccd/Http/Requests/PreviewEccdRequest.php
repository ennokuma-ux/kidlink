<?php

namespace App\Modules\Eccd\Http\Requests;

use App\Modules\Eccd\Models\EccdEvaluation;

class PreviewEccdRequest extends EccdRequest
{
    // Permits preview only for the Child Development Worker assigned to this child.
    public function authorize(): bool
    {
        return $this->user()->can('start', [EccdEvaluation::class, $this->route('student')]);
    }

    // Accepts a test date and optional term for the read-only plan preview.
    public function rules(): array
    {
        return ['tested_on' => ['nullable', 'date_format:Y-m-d'], 'term_id' => ['nullable', 'integer', 'min:1']];
    }
}
