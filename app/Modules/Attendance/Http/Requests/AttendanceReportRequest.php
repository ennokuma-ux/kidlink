<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\Enums\ReportGroup;

class AttendanceReportRequest extends AttendancePageRequest
{
    // Validates print mode and accepts the historical unplaced group as a section choice.
    public function rules(): array
    {
        $rules = parent::rules() + ['print' => ['nullable', 'boolean']];
        if ($this->input('section') === ReportGroup::Unplaced->value) {
            $rules['section'] = ['in:'.ReportGroup::Unplaced->value];
        }

        return $rules;
    }

    // Resolves the requested report group or defers to the default section.
    public function group(): int|ReportGroup|null
    {
        return $this->validated('section') === ReportGroup::Unplaced->value
            ? ReportGroup::Unplaced : ($this->integer('section') ?: null);
    }
}
