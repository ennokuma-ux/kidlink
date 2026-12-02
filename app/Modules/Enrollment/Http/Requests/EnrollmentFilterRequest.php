<?php

namespace App\Modules\Enrollment\Http\Requests;

use App\Modules\Enrollment\EnrollmentRules;
use App\Modules\Enrollment\Models\Enrollment;
use Illuminate\Foundation\Http\FormRequest;

class EnrollmentFilterRequest extends FormRequest
{
    // Limits the center-wide enrollment list to the Super Admin.
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Enrollment::class);
    }

    // Validates the school-year list filters.
    public function rules(): array
    {
        return EnrollmentRules::filters();
    }
}
