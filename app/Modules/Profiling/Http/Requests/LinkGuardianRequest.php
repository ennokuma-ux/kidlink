<?php

namespace App\Modules\Profiling\Http\Requests;

use App\Modules\Profiling\Enums\GuardianRelationship;
use App\Modules\Profiling\GuardianRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LinkGuardianRequest extends FormRequest
{
    // Allows another link only to a guardian the staff member can already access.
    public function authorize(): bool
    {
        return $this->user()->can('link', [$this->route('guardian'), $this->route('student')]);
    }

    // Validates only the properties specific to this child and guardian association.
    public function rules(): array
    {
        return [
            'relationship' => ['required', Rule::enum(GuardianRelationship::class)],
            'is_primary' => ['nullable', 'boolean'],
        ];
    }

    // Uses the guardian form's translated labels.
    public function attributes(): array
    {
        return GuardianRules::attributes();
    }
}
