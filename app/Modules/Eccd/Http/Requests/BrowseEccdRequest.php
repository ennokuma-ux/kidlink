<?php

namespace App\Modules\Eccd\Http\Requests;

use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Profiling\Enums\StudentAccountSort;
use App\Modules\Profiling\Enums\StudentSex;
use Illuminate\Validation\Rule;

class BrowseEccdRequest extends EccdRequest
{
    // Validates roster filters while preserving bookmarked ECCD child links.
    public function rules(): array
    {
        $selection = [
            'student_id' => ['nullable', 'integer', 'min:1'],
            'child_id' => ['nullable', 'integer', 'min:1'],
        ];
        if ($this->routeIs('teacher.eccd.index') && $this->filled('student_id')) {
            return $selection;
        }

        return $selection + CdwRecordFilters::rules() + [
            'sex' => ['nullable', Rule::enum(StudentSex::class)],
            'sort' => ['nullable', Rule::enum(StudentAccountSort::class)],
            'chart_child' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:'.config('kidlink.eccd.max_detail_length')],
        ];
    }
}
