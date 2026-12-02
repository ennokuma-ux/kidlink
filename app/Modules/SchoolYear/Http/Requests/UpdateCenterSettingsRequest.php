<?php

namespace App\Modules\SchoolYear\Http\Requests;

class UpdateCenterSettingsRequest extends SetupRequest
{
    // Validates the center identity, enrollment range and attendance settings.
    public function rules(): array
    {
        return [
            'notify_guardians_attendance' => ['sometimes', 'boolean'],
            'center_name' => ['required', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:255'],
            'municipality' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'enrollment_age_min_months' => ['required', 'integer', 'min:0', 'max:'.self::MAX_DATABASE_INTEGER],
            'enrollment_age_max_months' => ['required', 'integer', 'gte:enrollment_age_min_months', 'max:'.self::MAX_DATABASE_INTEGER],
            'attendance_late_cutoff' => ['required', 'date_format:H:i'],
            'attendance_grace_days' => ['required', 'integer', 'min:0', 'max:'.self::MAX_DATABASE_INTEGER],
        ];
    }
}
