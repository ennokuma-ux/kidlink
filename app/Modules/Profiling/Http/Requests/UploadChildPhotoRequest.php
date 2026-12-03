<?php

namespace App\Modules\Profiling\Http\Requests;

use App\Modules\Profiling\Models\ChildPhotoReview;
use Illuminate\Foundation\Http\FormRequest;

class UploadChildPhotoRequest extends FormRequest
{
    // Allows staff maintenance and limits parent submissions to the child's own guardians.
    public function authorize(): bool
    {
        $student = $this->route('student');

        return $this->routeIs('parent.children.photo.store')
            ? $this->user()->can('requestUpload', [ChildPhotoReview::class, $student])
            : $this->user()->can('update', $student);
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
