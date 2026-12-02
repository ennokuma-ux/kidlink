<?php

namespace App\Modules\Profiling\Http\Requests;

use App\Modules\Profiling\GuardianRules;
use Illuminate\Foundation\Http\FormRequest;

class OwnGuardianDetailsRequest extends FormRequest
{
    // Allows parent accounts to submit changes to their own details page.
    public function authorize(): bool
    {
        return $this->user()->role === 'parent';
    }

    // Accepts only the parent's editable occupation, education and contact fields.
    public function rules(): array
    {
        return GuardianRules::details();
    }

    // Uses the guardian form's translated labels.
    public function attributes(): array
    {
        return GuardianRules::attributes();
    }
}
