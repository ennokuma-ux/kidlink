<?php

namespace App\Modules\Attendance\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class AttendancePageRequest extends FormRequest
{
    // Validates section selection and calendar filters shared by attendance pages.
    public function rules(): array
    {
        return [
            'section' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d', 'not_regex:/^0000/'],
            'month' => ['nullable', 'date_format:Y-m', 'not_regex:/^0000/'],
            'search' => ['nullable', 'string', 'max:'.config('kidlink.attendance.search_limit')],
        ] + \App\Modules\Profiling\CdwRecordFilters::rules();
    }

    // Supplies localized feedback for browsing filters.
    public function messages(): array
    {
        return __('attendance.validation');
    }

    // Returns the requested day, defaulting to the center's current date.
    public function day(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('date') ?? today()->toDateString());
    }

    // Returns the first day of the requested month, defaulting to the current month.
    public function month(): CarbonImmutable
    {
        return CarbonImmutable::parse(($this->validated('month') ?? today()->format('Y-m')).'-01');
    }
}
