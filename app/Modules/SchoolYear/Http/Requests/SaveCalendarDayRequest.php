<?php

namespace App\Modules\SchoolYear\Http\Requests;

use App\Modules\SchoolYear\Enums\CalendarDayType;
use Illuminate\Validation\Rule;

class SaveCalendarDayRequest extends SetupRequest
{
    // Validates the date, exception type and title for a calendar entry.
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'type' => ['required', Rule::enum(CalendarDayType::class)],
            'title' => ['required', 'string', 'max:255'],
        ];
    }
}
