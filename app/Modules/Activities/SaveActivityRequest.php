<?php

namespace App\Modules\Activities;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveActivityRequest extends FormRequest
{
    // Authorizes the owner before exposing scheduling validation errors.
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity === null || (int) $activity->teacher_id === (int) $this->user()->id;
    }

    // Validates the activity slot and target fields before scheduling.
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:'.config('kidlink.profiling.text_limit')],
            'type' => ['required', Rule::enum(ActivityType::class)],
            'scheduled_on' => ['nullable', 'date_format:Y-m-d', 'not_regex:/^0000/'],
            'day_of_week' => ['required_without:scheduled_on', Rule::in(config('kidlink.activities.weekdays'))],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'target_mode' => ['required', Rule::enum(ActivityTarget::class)],
            'group_name' => ['nullable', 'string', 'max:'.config('kidlink.profiling.text_limit')],
            'target_student_ids' => ['nullable', 'required_if:target_mode,'.ActivityTarget::Individual->value, 'array', 'list', 'min:1', 'max:'.config('kidlink.activities.target_limit')],
            'target_student_ids.*' => ['integer', 'distinct'],
            'week' => ['nullable', 'date_format:Y-m-d', 'not_regex:/^0000/'],
        ];
    }
}
