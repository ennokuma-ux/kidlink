<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\Enums\CorrectionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorrectionQueueRequest extends FormRequest
{
    // Validates the queue's status and attendance date filters.
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(CorrectionStatus::class)],
            'date' => ['nullable', 'date_format:Y-m-d', 'not_regex:/^0000/'],
            'search' => ['nullable', 'string', 'max:'.config('kidlink.attendance.search_limit')],
        ];
    }

    // Supplies localized feedback for corrections filters.
    public function messages(): array
    {
        return __('attendance.validation');
    }
}
