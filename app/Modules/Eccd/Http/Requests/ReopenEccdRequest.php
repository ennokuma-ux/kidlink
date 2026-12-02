<?php

namespace App\Modules\Eccd\Http\Requests;

class ReopenEccdRequest extends EccdRequest
{
    // Gives reopening access only to the authorized Super Admin.
    public function authorize(): bool
    {
        return $this->user()->can('reopen', $this->route('evaluation'));
    }

    // Requires a reason for changing the publication state.
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:'.config('kidlink.eccd.max_note_length')]];
    }

    // Shows the appropriate reason prompt if it was left empty.
    public function messages(): array
    {
        return ['reason.required' => __('eccd_checklist.errors.reopen_reason')] + parent::messages();
    }
}
