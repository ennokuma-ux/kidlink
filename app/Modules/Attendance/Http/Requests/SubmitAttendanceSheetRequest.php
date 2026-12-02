<?php

namespace App\Modules\Attendance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SubmitAttendanceSheetRequest extends FormRequest
{
    // Refuses confirmation by anyone other than the section's assigned worker.
    public function authorize(): \Illuminate\Auth\Access\Response
    {
        return Gate::forUser($this->user())->inspect('view', $this->route('sheet'));
    }

    // Accepts only the sealed review that the worker confirmed.
    public function rules(): array
    {
        return ['review_token' => ['required', 'string']];
    }

    // Supplies localized feedback when the review seal is missing or invalid.
    public function messages(): array
    {
        return __('attendance.validation');
    }
}
