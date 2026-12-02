<?php

namespace App\Modules\Enrollment\Http\Requests;

use App\Modules\Enrollment\Models\EnrollmentImport;
use Illuminate\Foundation\Http\FormRequest;

class UploadEnrollmentCsvRequest extends FormRequest
{
    // Checks that the staff member can stage an enrollment file.
    public function authorize(): bool
    {
        return $this->user()->can('create', EnrollmentImport::class);
    }

    // Accepts a bounded CSV upload.
    public function rules(): array
    {
        return ['csv' => ['required', 'file', 'extensions:csv', 'mimes:csv,txt', 'max:'.config('kidlink.enrollment.csv_max_kb')]];
    }

    // Gives the uploaded file its localized form label.
    public function attributes(): array
    {
        return ['csv' => __('enrollment.csv.file')];
    }
}
