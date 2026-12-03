<?php

namespace App\Modules\Expert\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class FollowUpRecommendationRequest extends FormRequest
{
    // Checks current assignment before recording the follow-up.
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('recommendation'));
    }

    // Bounds the optional follow-up note.
    public function rules(): array
    {
        return ['follow_up_note' => ['nullable', 'string', 'max:'.config('kidlink.expert.review_note_max')]];
    }
}
