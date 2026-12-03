<?php

namespace App\Modules\Expert\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReviewRecommendationRequest extends FormRequest
{
    // Checks current assignment before validating the decision.
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('recommendation'));
    }

    // Requires an explanation for dismissal and bounds the stored note.
    public function rules(): array
    {
        return [
            'share' => ['sometimes', 'boolean'],
            'review_note' => [$this->routeIs('teacher.recommendations.dismiss') ? 'required' : 'nullable', 'string',
                'max:'.config('kidlink.expert.review_note_max')],
        ];
    }

    // Explains why a dismissed recommendation needs a written reason.
    public function messages(): array
    {
        return ['review_note.required' => __('expert.dismiss_note_required')];
    }
}
