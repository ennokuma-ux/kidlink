<?php

namespace App\Modules\Profiling\Http\Requests;

use App\Models\AccountRequest;
use App\Modules\Enrollment\IntakeRules;
use App\Modules\Profiling\Enums\RequestedAccountRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitAccountRequest extends FormRequest
{
    // Uses the child intake on the existing CDW child account route.
    protected function prepareForValidation(): void
    {
        if ($this->routeIs('teacher.accounts.store')) {
            $this->merge(['role' => RequestedAccountRole::Child->value]);
        }
    }

    // Allows a CDW to submit parent and child account requests.
    public function authorize(): bool
    {
        return $this->user()->can('create', AccountRequest::class);
    }

    // Accepts the child intake or the existing parent login details.
    public function rules(): array
    {
        $role = ['role' => ['required', Rule::enum(RequestedAccountRole::class)]];
        if ($this->input('role') === RequestedAccountRole::Child->value) {
            return $role + IntakeRules::rules() + [
                'school_year_id' => ['nullable', 'integer', 'min:1'],
                'email' => ['prohibited'],
                'password' => ['prohibited'],
            ];
        }

        $name = ['required', 'string', 'max:'.config('kidlink.profiling.name_limit')];

        return $role + [
            'first_name' => $name, 'last_name' => $name,
            'email' => ['required', 'email', 'max:'.config('kidlink.profiling.text_limit'), 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:'.config('kidlink.ui.password_min_length')],
            'contact' => ['nullable', 'string', 'max:'.config('kidlink.ui.contact_limit')],
        ];
    }

    // Names the intake fields in the worker's validation feedback.
    public function attributes(): array
    {
        return IntakeRules::attributes() + ['school_year_id' => __('enrollment.fields.school_year')];
    }
}
