<?php

namespace App\Modules\SchoolYear\Http\Requests;

use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Foundation\Http\FormRequest;

class SaveSectionAudioRequest extends FormRequest
{
    // Uses the school-year policy to check the actor's section assignment.
    public function authorize(): bool
    {
        return $this->user()->can('manageSectionAudio', [SchoolYear::class, $this->route('section')]);
    }

    // Requires an explicit boolean for each class audio switch.
    public function rules(): array
    {
        return [
            'game_music' => ['required', 'boolean'],
            'game_sounds' => ['required', 'boolean'],
        ];
    }

    // Names the class switches in the current language.
    public function attributes(): array
    {
        return ['game_music' => __('game_audio.music'), 'game_sounds' => __('game_audio.sounds')];
    }
}
