<?php

namespace App\Modules\Profiling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DecideChildPhotoRequest extends FormRequest
{
    // Authorizes the current CDW before validating the decision.
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('photoReview'));
    }

    // Requires a parent-facing explanation when a photo is rejected.
    public function rules(): array
    {
        return [
            'reason' => [$this->routeIs('teacher.photo-reviews.reject') ? 'required' : 'prohibited', 'string',
                'max:'.config('kidlink.media.photo_review_reason_max')],
        ];
    }

    // Names the rejection reason in validation messages.
    public function attributes(): array
    {
        return ['reason' => __('photo_reviews.reason')];
    }
}
