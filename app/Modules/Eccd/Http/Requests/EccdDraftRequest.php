<?php

namespace App\Modules\Eccd\Http\Requests;

class EccdDraftRequest extends EccdRequest
{
    // Permits write requests on a draft only for its responsible CDW.
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('evaluation'));
    }

    // Requires the draft revision when applying or undoing a response.
    public function rules(): array
    {
        return ['revision' => ['required', 'integer', 'min:0']];
    }
}
