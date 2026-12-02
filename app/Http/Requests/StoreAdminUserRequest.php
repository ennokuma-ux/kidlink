<?php

namespace App\Http\Requests;

use App\Models\Student;
use App\Modules\Profiling\Enums\StudentSex;
use App\Rules\AcademicYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminUserRequest extends FormRequest
{
    // Validates account details and requires a recorded sex and birth date for children.
    public function rules(): array
    {
        $role = $this->input('role');
        $passwordRequirement = in_array($role, ['student', 'parent'], true) ? 'nullable' : 'required';

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => [$passwordRequirement, 'string', 'min:'.config('kidlink.ui.password_min_length')],
            'role' => ['required', Rule::in(['super_admin', 'teacher', 'parent', 'student'])],
            'contact' => ['nullable', 'string', 'max:255'],
            'sex' => ['exclude_unless:role,student', 'required', Rule::enum(StudentSex::class)],
            'date_of_birth' => ['exclude_unless:role,student', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'class_name' => ['nullable', 'string', 'max:255', Rule::in(Student::SECTIONS)],
            'dominant_hand' => ['nullable', 'string', 'max:255', Rule::in(Student::HANDS)],
            'academic_year' => ['nullable', 'string', new AcademicYear],
            'teacher_id' => ['nullable', 'integer'],
            'parent_ids' => ['nullable', 'array'],
            'parent_ids.*' => ['integer'],
        ];
    }

    // Provides translated validation messages for the new child profile fields.
    public function messages(): array
    {
        return __('school_year.child_form.validation');
    }
}
