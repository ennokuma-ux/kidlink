<?php

namespace App\Http\Requests;

use App\Modules\Profiling\Enums\Handedness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminUserRequest extends FormRequest
{
    // Validates the account details and accepts an explicit empty set of family links.
    public function rules(): array
    {
        $account = $this->route('user');
        $limit = config('kidlink.profiling.text_limit');
        $rules = [
            'first_name' => ['required', 'string', 'max:'.$limit],
            'last_name' => ['required', 'string', 'max:'.$limit],
            'email' => ['required', 'email', 'max:'.$limit, Rule::unique('users')->ignore($account)],
            'contact' => ['nullable', 'string', 'max:'.$limit],
            'password' => ['nullable', 'string', 'min:'.config('kidlink.ui.password_min_length')],
            'is_active' => ['nullable', 'boolean'],
        ];

        return match ($account->role) {
            'parent' => $rules + ['student_ids' => ['nullable', 'array', 'list', Rule::exists('students', 'id')], 'student_ids.*' => ['integer']],
            'student' => $rules + [
                'parent_ids' => ['nullable', 'array', 'list', Rule::exists('users', 'id')->where('role', 'parent')],
                'parent_ids.*' => ['integer'],
                'dominant_hand' => ['nullable', Rule::enum(Handedness::class)],
            ],
            default => $rules,
        };
    }
}
