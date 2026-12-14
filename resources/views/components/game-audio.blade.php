@props(['topic' => 'home', 'student' => null])

@php
    $audio = app(\App\Games\GameAudio::class)->forStudent($student ?? request()->attributes->get('gameStudent'), $topic);
    $music = isset($audio['music']);
    $sounds = isset($audio['effects']);
    $label = $music && $sounds ? 'all' : ($music ? 'music' : 'sounds');
@endphp

@if($music || $sounds)
    <button type="button" id="kidlink-audio-toggle" data-allow-repeat
        class="kl-focus inline-flex size-16 shrink-0 items-center justify-center rounded-2xl border border-kl-border bg-kl-surface text-kl-primary"
        aria-label="{{ __('game_audio.toggle.'.$label) }}" title="{{ __('game_audio.toggle.'.$label) }}"
        aria-pressed="{{ $audio['startsOn'] ? 'false' : 'true' }}">
        <svg aria-hidden="true" class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M11 4 6 9H3v6h3l5 5V4Z" />
            <path data-sound-on d="M15 9a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12" @unless($audio['startsOn']) style="display:none" @endunless />
            <path data-sound-off d="m15 9 6 6m0-6-6 6" @if($audio['startsOn']) style="display:none" @endif />
        </svg>
    </button>
    <script id="kidlink-audio-config" type="application/json">@json($audio, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
    <script src="{{ \App\Support\Asset::v('js/kidlink-audio.js') }}"></script>
@endif
