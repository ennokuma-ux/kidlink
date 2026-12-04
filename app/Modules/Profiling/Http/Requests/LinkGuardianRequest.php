<?php

namespace App\Modules\Profiling\Http\Requests;

use App\Modules\Profiling\Enums\GuardianRelationship;
use App\Modules\Profiling\GuardianRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LinkGuardianRequest extends FormRequest
{
    // Checks permission for the selected guardian or parent account.
    public function authorize(): bool
    {
        $student = $this->route('student');

        return $this->routeIs('children.guardians.link-account')
            ? $this->user()->can('linkGuardianAccount', $student)
            : $this->user()->can('link', [$this->route('guardian'), $student]);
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
