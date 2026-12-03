<?php

namespace App\Modules\SchoolYear\Http\Requests;

use App\Modules\SchoolYear\Enums\SectionSession;
use Illuminate\Validation\Rule;

class SaveSectionRequest extends SetupRequest
{
    // Validates section fields and the optional CDW identifier.
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'age_min_months' => ['required', 'integer', 'min:0', 'max:'.self::MAX_DATABASE_INTEGER],
            'age_max_months' => ['required', 'integer', 'min:0', 'max:'.self::MAX_DATABASE_INTEGER],
            'session' => ['nullable', Rule::enum(SectionSession::class)],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_DATABASE_INTEGER],
            'teacher_id' => ['nullable', 'integer', 'min:1'],
            'place_matching' => ['sometimes', 'boolean'],
            'game_music' => ['sometimes', 'required', 'boolean'],
            'game_sounds' => ['sometimes', 'required', 'boolean'],
        ];
    }

    // Adds the localized labels for both class audio switches.
    public function attributes(): array
    {
        return parent::attributes() + ['game_music' => __('game_audio.music'), 'game_sounds' => __('game_audio.sounds')];
    }
}
