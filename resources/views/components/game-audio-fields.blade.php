@props(['section' => null, 'useOld' => true])

@foreach(['game_music' => 'music', 'game_sounds' => 'sounds'] as $field => $label)
    <label class="flex items-center gap-3 text-sm font-semibold text-kl-ink">
        <input type="hidden" name="{{ $field }}" value="0">
        <input class="kl-focus size-5 accent-kl-accent" type="checkbox" role="switch" name="{{ $field }}" value="1"
            @checked($useOld ? old($field, $section?->{$field} ?? true) : $section?->{$field} ?? true)>
        {{ __('game_audio.'.$label) }}
    </label>
@endforeach
