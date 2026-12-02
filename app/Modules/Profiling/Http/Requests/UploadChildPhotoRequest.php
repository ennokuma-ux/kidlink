<?php

namespace App\Modules\Profiling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadChildPhotoRequest extends FormRequest
{
    // Checks that the staff member can manage photos for this child.
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('student'));
    }

    // Requires a bounded JPEG or PNG upload and an explicit guardian consent statement.
    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'mimetypes:image/jpeg,image/png', 'extensions:jpg,jpeg,png', 'max:'.config('kidlink.media.max_upload_kb')],
            'guardian_consent' => ['required', 'accepted'],
        ];
    }

    // Names the photo and guardian consent controls in validation feedback.
    public function attributes(): array
    {
        return [
            'photo' => __('profiling.photo'),
            'guardian_consent' => __('profiling.consent'),
        ];
    }
}
