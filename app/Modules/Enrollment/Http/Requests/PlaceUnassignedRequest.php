<?php

namespace App\Modules\Enrollment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PlaceUnassignedRequest extends FormRequest
{
    // Limits the bulk action to a distinct selection from the displayed page.
    public function rules(): array
    {
        return [
            'enrollment_ids' => ['required', 'array', 'list', 'max:'.config('kidlink.enrollment.page_size')],
            'enrollment_ids.*' => ['integer', 'min:1', 'distinct'],
        ];
    }

    // Explains how to select enrollments for bulk placement.
    public function messages(): array
    {
        return ['enrollment_ids.required' => __('hardening.placement_selection_required')];
    }
}
