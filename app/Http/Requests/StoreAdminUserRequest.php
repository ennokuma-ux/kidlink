<?php

namespace App\Http\Requests;

use App\Modules\Enrollment\EnrollmentRules;
use App\Modules\Profiling\Enums\Handedness;
use App\Modules\Profiling\Enums\StudentSex;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminUserRequest extends FormRequest
{
    // Validates account details and requires a recorded sex and birth date for children.
    public function rules(): array
    {
        $role = $this->input('role');
        $password = in_array($role, ['student', 'parent'], true)
            ? ['exclude'] : ['required', 'string', 'min:'.config('kidlink.ui.password_min_length')];
        $enrollment = array_intersect_key(EnrollmentRules::rules(), array_flip(['section_id', 'enrolled_on', 'eligibility_reason']));

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:'.config('kidlink.profiling.text_limit'), 'unique:users,email'],
            'password' => $password,
            'role' => ['required', Rule::in(['super_admin', 'teacher', 'parent', 'student'])],
            'contact' => ['nullable', 'string', 'max:255'],
            'sex' => ['exclude_unless:role,student', 'required', Rule::enum(StudentSex::class)],
            'date_of_birth' => ['exclude_unless:role,student', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'dominant_hand' => ['exclude_unless:role,student', 'nullable', Rule::enum(Handedness::class)],
            'teacher_id' => ['exclude_unless:role,student', 'nullable', 'integer'],
            'parent_ids' => ['exclude_unless:role,student', 'nullable', 'array', 'list'],
            'parent_ids.*' => ['integer'],
        ] + array_map(fn (array $rules) => ['exclude_unless:role,student', ...$rules], $enrollment);
    }

    // Provides translated validation messages for the new child profile fields.
    public function messages(): array
    {
        return __('school_year.child_form.validation');
    }
}
