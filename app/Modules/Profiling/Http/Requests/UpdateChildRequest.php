<?php

namespace App\Modules\Profiling\Http\Requests;

use App\Modules\Profiling\ChildProfileRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChildRequest extends FormRequest
{
    // Checks that the staff member can edit this child.
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('student'));
    }

    // Validates the basic child profile without changing its enrollments.
    public function rules(): array
    {
        return ChildProfileRules::rules() + ['color_helper' => ['sometimes', 'required', 'boolean']];
    }

    // Uses the child form's localized field names in validation messages.
    public function attributes(): array
    {
        return ChildProfileRules::attributes() + ['color_helper' => __('colors.helper')];
    }
}
