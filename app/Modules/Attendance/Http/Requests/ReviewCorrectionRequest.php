<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\Models\AttendanceCorrection;
use Illuminate\Foundation\Http\FormRequest;

class ReviewCorrectionRequest extends FormRequest
{
    // Limits decisions to the active Super Admin role.
    public function authorize(): bool
    {
        return $this->user()->can('review', AttendanceCorrection::class);
    }

    // Validates the optional review note.
    public function rules(): array
    {
        return ['review_note' => ['nullable', 'string', 'max:'.config('kidlink.attendance.reason_limit')]];
    }

    // Supplies localized feedback for the optional note.
    public function messages(): array
    {
        return __('attendance.validation');
    }
}
