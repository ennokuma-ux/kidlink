<?php

namespace App\Modules\SchoolYear\Http\Requests;

use App\Modules\SchoolYear\AssessmentTermDates;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Validation\Validator;

class SaveAssessmentTermsRequest extends SetupRequest
{
    // Restricts term setup to the school year administrator.
    public function authorize(): bool
    {
        return $this->user()->can('manage', SchoolYear::class);
    }

    // Requires three ordered date ranges with optional custom names.
    public function rules(): array
    {
        return [
            'terms' => ['required', 'array', 'list', 'size:'.AssessmentTermDates::COUNT],
            'terms.*' => ['required', 'array:name,starts_on,ends_on'],
            'terms.*.name' => ['nullable', 'string', 'max:'.config('kidlink.school_year.assessment_term_name_length')],
            'terms.*.starts_on' => ['required', 'date_format:Y-m-d'],
            'terms.*.ends_on' => ['required', 'date_format:Y-m-d'],
        ];
    }

    // Checks that both endpoints fit the year and each term starts after the previous one.
    public function after(): array
    {
        return [
            // Checks coherent date ranges once the date inputs have passed format validation.
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $year = $this->route('schoolYear');
                $previousEnd = null;
                foreach ($this->input('terms') as $index => $term) {
                    $start = $term['starts_on'];
                    $end = $term['ends_on'];
                    if (! $year->containsDate($start) || ! $year->containsDate($end) || $start > $end) {
                        $validator->errors()->add("terms.$index.ends_on", __('eccd_terms.errors.range'));
                    }
                    if ($previousEnd !== null && $start <= $previousEnd) {
                        $validator->errors()->add("terms.$index.starts_on", __('eccd_terms.errors.overlap'));
                    }
                    $previousEnd = $end;
                }
            },
        ];
    }

    // Localizes the field names and the exact term count errors.
    public function attributes(): array
    {
        return [
            'terms' => __('eccd_terms.title'),
            'terms.*.name' => __('eccd_terms.name'),
            'terms.*.starts_on' => __('school_year.fields.starts_on'),
            'terms.*.ends_on' => __('school_year.fields.ends_on'),
        ];
    }
}
