<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\Enums\ReportGroup;

class AttendanceReportRequest extends AttendancePageRequest
{
    // Accepts the historical unplaced group as well as ordinary section IDs.
    public function rules(): array
    {
        if ($this->input('section') === ReportGroup::Unplaced->value) {
            return ['section' => ['in:'.ReportGroup::Unplaced->value]] + parent::rules();
        }

        return parent::rules();
    }

    // Resolves the requested report group or defers to the default section.
    public function group(): int|ReportGroup|null
    {
        return $this->validated('section') === ReportGroup::Unplaced->value
            ? ReportGroup::Unplaced : ($this->integer('section') ?: null);
    }
}
