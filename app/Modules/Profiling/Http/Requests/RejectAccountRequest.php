<?php

namespace App\Modules\Profiling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectAccountRequest extends FormRequest
{
    // Validates the optional note explaining the administrator's decision.
    public function rules(): array
    {
        return ['review_notes' => ['nullable', 'string', 'max:'.config('kidlink.ui.review_notes_limit')]];
    }

    // Names the review note field in feedback to the administrator.
    public function attributes(): array
    {
        return ['review_notes' => __('account_review.reason')];
    }
}
