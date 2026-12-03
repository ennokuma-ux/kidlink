<?php

namespace App\Modules\Enrollment\Http\Requests;

use App\Modules\Enrollment\EnrollmentRules;
use App\Modules\Enrollment\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;

class SaveEnrollmentRequest extends FormRequest
{
    // Restricts intake edits to staff authorized for the child and school year.
    public function authorize(): bool
    {
        $child = $this->route('student');
        $enrollment = $this->route('enrollment');

        return $enrollment === null
            ? $this->user()->can('create', [Enrollment::class, $child])
            : $this->user()->can('update', [$enrollment, $child]);
    }

    // Validates the editable fields of a school year enrollment.
    public function rules(): array
    {
        $year = $this->route('enrollment') === null ? ['school_year_id' => ['nullable', 'integer', 'exists:school_years,id']] : [];

        return EnrollmentRules::rules() + $year;
    }

    // Uses the enrollment screen's labels for validation feedback.
    public function attributes(): array
    {
        return EnrollmentRules::attributes() + ['school_year_id' => __('enrollment.fields.school_year')];
    }
}
