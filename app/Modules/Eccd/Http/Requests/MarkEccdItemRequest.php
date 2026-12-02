<?php

namespace App\Modules\Eccd\Http\Requests;

use App\Modules\Eccd\Enums\Mark;
use Illuminate\Validation\Rule;

class MarkEccdItemRequest extends EccdDraftRequest
{
    // Accepts only manual responses and requires a comment with every hyphen.
    public function rules(): array
    {
        return parent::rules() + [
            'mark' => ['required', Rule::enum(Mark::class)->only([Mark::Present, Mark::Absent])],
            'comment' => ['required_if:mark,'.Mark::Absent->value, 'nullable', 'string', 'max:'.config('kidlink.eccd.max_note_length')],
        ];
    }

    // Uses the booklet's explanation prompt when a hyphen is missing its comment.
    public function messages(): array
    {
        return ['comment.required_if' => __('eccd_checklist.errors.absent_comment')] + parent::messages();
    }
}
