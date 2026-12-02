<?php

namespace App\Modules\Notifications\Http\Requests;

use App\Models\Announcement;
use App\Models\AnnouncementPoll;
use App\Modules\Notifications\Enums\AnnouncementAudience;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublishAnnouncementRequest extends FormRequest
{
    // Limits publishing to staff who may create an announcement.
    public function authorize(): bool
    {
        return $this->user()->can('create', Announcement::class);
    }

    // Converts empty poll fields and omitted audience values to their defaults.
    protected function prepareForValidation(): void
    {
        $this->merge(['audience' => $this->input('audience', AnnouncementAudience::Everyone->value)]);
        if ($this->boolean('poll_enabled')) {
            $this->merge(['poll_options' => collect((array) $this->input('poll_options', []))
                ->map(fn ($option) => is_string($option) ? trim($option) : '')
                ->filter(fn ($option) => $option !== '')->values()->all()]);
        }
    }

    // Validates the post, scoped audience and optional poll.
    public function rules(): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:5000',
            'tag' => ['nullable', 'string', Rule::in(array_keys(Announcement::TAGS))],
            'is_pinned' => 'nullable|boolean',
            'poll_enabled' => 'nullable|boolean',
            'audience' => ['required', Rule::enum(AnnouncementAudience::class)],
            'section_id' => ['exclude_unless:audience,'.AnnouncementAudience::Section->value, 'required', 'integer', 'exists:sections,id'],
        ];

        if ($this->boolean('poll_enabled')) {
            $rules += [
                'poll_question' => 'required|string|max:255',
                'poll_options' => ['required', 'array', 'min:'.AnnouncementPoll::MIN_OPTIONS, 'max:'.AnnouncementPoll::MAX_OPTIONS],
                'poll_options.*' => 'string|max:150|distinct:ignore_case',
                'poll_multiple' => 'nullable|boolean',
                'poll_closes_at' => 'nullable|date|after:now',
            ];
        }

        return $rules;
    }

    // Preserves the announcement form's localized feedback.
    public function messages(): array
    {
        return [
            'title.required' => __('notifications.validation.title_required'),
            'title.max' => __('notifications.validation.title_max'),
            'body.required' => __('notifications.validation.body_required'),
            'body.max' => __('notifications.validation.body_max'),
            'tag.in' => __('notifications.validation.tag_in'),
            'poll_question.required' => __('notifications.validation.poll_question_required'),
            'poll_options.required' => __('notifications.validation.poll_options_min', ['min' => AnnouncementPoll::MIN_OPTIONS]),
            'poll_options.min' => __('notifications.validation.poll_options_min', ['min' => AnnouncementPoll::MIN_OPTIONS]),
            'poll_options.max' => __('notifications.validation.poll_options_max', ['max' => AnnouncementPoll::MAX_OPTIONS]),
            'poll_options.*.distinct' => __('notifications.validation.poll_options_distinct'),
            'poll_closes_at.after' => __('notifications.validation.poll_closes_at_after'),
        ];
    }
}
