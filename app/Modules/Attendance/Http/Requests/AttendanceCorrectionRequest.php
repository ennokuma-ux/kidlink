<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\Actions\AttendanceProof;
use App\Modules\Attendance\Enums\AttendanceStatus;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AttendanceCorrectionRequest extends FormRequest
{
    // Refuses requests for a record the worker does not own or that is not published.
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('requestCorrection', $this->route('attendance'));
    }

    // Requires a status and explanation, with an arrival time when the action needs one.
    public function rules(): array
    {
        return [
            'proof' => AttendanceProof::rules(),
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
            'arrival_time' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:'.config('kidlink.attendance.reason_limit')],
        ];
    }

    // Supplies localized feedback for the proposed correction.
    public function messages(): array
    {
        return __('attendance.validation');
    }
}
