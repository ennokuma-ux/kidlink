<?php

namespace App\Modules\Profiling\Http\Requests;

use App\Modules\Profiling\GuardianRules;
use Illuminate\Foundation\Http\FormRequest;

class SaveGuardianRequest extends FormRequest
{
    // Limits profile changes to staff authorized for the child and current guardian.
    public function authorize(): bool
    {
        $child = $this->route('student');
        $guardian = $this->route('guardian');

        return $this->user()->can('update', $guardian === null ? $child : [$guardian, $child]);
    }

    // Validates the adult's record and allows linking a login on creation.
    public function rules(): array
    {
        return GuardianRules::profile(allowLogin: $this->route('guardian') === null);
    }

    // Uses guardian form labels in validation messages.
    public function attributes(): array
    {
        return GuardianRules::attributes();
    }
}
