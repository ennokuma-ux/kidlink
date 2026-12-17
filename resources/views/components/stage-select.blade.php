@props([
    'game',            // game slug, e.g. 'numbers'
    'topic',           // switcher topic, e.g. 'numbers'
    'lang',            // lang key prefix in lang/*/game.php, e.g. 'whats_missing'
    'levels' => [],
    'totalScore' => 0,
    'tagline' => null, // override for games whose tagline lives outside lang/game.php
    'embedded' => false, // true on a play page: the map sits above the board without its own header
    'playing' => null,   // the stage shown on the board below, when embedded
])

@php
    $mapArt = config("kidlink.games.maps.{$topic}");
    $current = collect($levels)->firstWhere('current', true) ?? collect($levels)->first();
@endphp

@push('styles')
<style>
    .ss-page {
        --ss-accent: rgb(var(--kl-primary));
        --ss-dark: rgb(var(--kl-ink));
        min-height: 100vh;
    }
    .ss-page.ss-embedded { min-height: 0; }
    .ss-map {
        position: relative;
        width: 100%;
        aspect-ratio: 12/7;
        border-radius: 24px;
        border: 4px solid rgb(var(--kl-topic-{{ $topic }}));
        overflow: hidden;
        box-shadow: 0 20px 40px rgb(var(--kl-ink) / 0.12);
        background: rgb(var(--kl-surface-muted));
    }
    .ss-map-image { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: .68; }
    .ss-road { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }

    /* One level button. Its centre is the point on the road. */
    .ss-node {
        position: absolute; z-index: 20; transform: translate(-50%, -50%);
        display: flex; flex-direction: column; align-items: center; text-decoration: none;
    }
    .ss-btn {
        position: relative; display: flex; align-items: center; justify-content: center;
        width: max(var(--kl-target, 64px), 4.4vw); height: max(var(--kl-target, 64px), 4.4vw);
        border-radius: 50%; border: 4px solid rgb(var(--kl-surface)); color: rgb(var(--kl-on-primary));
        font-family: 'Inter', system-ui, sans-serif; font-size: clamp(1rem, 1.7vw, 1.45rem);
        box-shadow: 0 6px 14px rgb(var(--kl-ink) / 0.25);
        transition: transform .2s ease;
    }
    .ss-node.is-open .ss-btn {
        background: rgb(var(--kl-primary));
    }
    .ss-node.is-open:hover .ss-btn { transform: scale(1.15); }
    .ss-node.is-playing .ss-btn { outline: 5px solid rgb(var(--kl-brand-yellow)); outline-offset: 3px; }
    .ss-node.is-current .ss-btn {
        animation: ssPulse 1.6s ease-in-out infinite;
    }
    .ss-check {
        position: absolute; right: -9px; bottom: -9px; width: 22px; height: 22px;
        border-radius: 50%; background: rgb(var(--kl-success)); border: 2px solid rgb(var(--kl-surface)); color: rgb(var(--kl-on-primary));
        display: flex; align-items: center; justify-content: center; font-size: 12px;
    }
    .ss-node.is-locked { cursor: not-allowed; }
    .ss-node.is-locked .ss-btn {
        background: rgb(var(--kl-surface-muted)); border-color: rgb(var(--kl-border) / .4); color: rgb(var(--kl-ink-muted)); box-shadow: 0 4px 10px rgb(var(--kl-ink) / 0.12);
    }
    .ss-node.is-locked .ss-btn .ico { font-size: clamp(1rem, 1.8vw, 1.5rem); }
    @keyframes ssPulse {
        0%, 100% { box-shadow: 0 6px 14px rgb(var(--kl-ink) / 0.25), 0 0 0 0 color-mix(in srgb, var(--ss-accent) 55%, transparent); }
        50%      { box-shadow: 0 6px 14px rgb(var(--kl-ink) / 0.25), 0 0 0 12px color-mix(in srgb, var(--ss-accent) 0%, transparent); }
    }
    .ss-label {
        position: absolute; top: calc(100% + 3px); background: rgb(var(--kl-surface)); padding: 1px 6px; border-radius: 12px;
        font-size: 0.65rem; font-weight: 800; white-space: nowrap; color: var(--ss-dark);
        box-shadow: 0 2px 4px rgb(var(--kl-ink) / 0.12);
    }
    .ss-label.is-easy { background: rgb(var(--kl-success) / .12); color: rgb(var(--kl-success)); }
    .ss-label.is-medium { background: rgb(var(--kl-warning-surface)); color: rgb(var(--kl-warning)); }
    .ss-label.is-hard { background: rgb(var(--kl-primary) / .12); color: rgb(var(--kl-primary)); }

    /* "You are here" marker over the current level. */
    .ss-here {
        position: absolute; z-index: 25; transform: translate(-50%, -150%);
        pointer-events: none;
    }
    .ss-here span {
        display: block; width: 24px; height: 24px; border-radius: 50%;
        background: var(--ss-accent); border: 3px solid rgb(var(--kl-surface));
        box-shadow: 0 0 14px color-mix(in srgb, var(--ss-accent) 60%, transparent), 0 4px 8px rgb(var(--kl-ink) / 0.2);
        animation: ssBounce 1s ease-in-out infinite;
    }
    @keyframes ssBounce { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }

    /* Finish flag above the last level. */
    .ss-flag {
        position: absolute; z-index: 21; transform: translate(-12%, -190%);
        font-size: clamp(1.4rem, 2.4vw, 2rem); color: var(--ss-dark);
        filter: drop-shadow(0 2px 3px rgb(var(--kl-ink) / 0.25)); pointer-events: none;
    }
    @media (max-width: 768px) {
        .ss-map { min-width: 36rem; aspect-ratio: 12/7; }
        .ss-label { font-size: .56rem; }
    }
    @media (max-width: 380px) {
        .ss-node[data-stage="4"] .ss-label { transform: translateX(-20%); }
    }
</style>
@endpush

@unless($embedded)
{{-- Welcome mascot: Kido for boys, Linka for girls --}}
<x-mascot float bounce state="start" :size="230" />

<x-child.game-header :game="$game" :level="$current['number'] ?? 0" :tier="$current['tier'] ?? null" stage-select>
    <x-game-audio />
</x-child.game-header>
@endunless

<div @class(['ss-page bg-kl-surface-muted kl-child-stage kl-child-topic-'.$topic, 'p-4 md:p-8' => ! $embedded, 'ss-embedded px-4 pt-6 sm:px-6' => $embedded]) @if($embedded) data-level-map @endif>
    <div @class(['mx-auto', 'max-w-7xl' => ! $embedded, 'max-w-[70rem]' => $embedded])>
        <div class="kl-child-card mb-5 flex flex-wrap items-center justify-between gap-3 p-4">
            @if($embedded)
                <p class="flex items-center gap-2 text-sm font-semibold text-kl-ink"><x-icon name="flag" class="size-5" />{{ __('child_game.pick_level_scroll') }}</p>
            @else
                <p class="text-sm text-kl-ink-muted">{{ $tagline ?? __('game.'.$lang.'_tagline') }}</p>
            @endif
            <span class="kl-child-pill kl-child-tint">{{ __('game.score_label') }} {{ $totalScore }}</span>
        </div>

        <x-games-switcher :topic="$topic" :current="$game" />

        <div class="overflow-x-auto rounded-3xl">
        <div class="ss-map">
            <img src="{{ \App\Support\Asset::v('assets/images/game/topics/'.$mapArt.'.webp') }}" alt="" class="ss-map-image" decoding="async">

            {{-- The road connects Practice and the scored stages. --}}
            <svg class="ss-road" viewBox="0 0 1200 700" preserveAspectRatio="none" aria-hidden="true">
                <path d="{{ \App\Support\StageMap::PATH }}" fill="none" stroke="rgb(var(--kl-border))" stroke-width="48" stroke-linecap="round"/>
                <path d="{{ \App\Support\StageMap::PATH }}" fill="none" stroke="rgb(var(--kl-surface-muted))" stroke-width="38" stroke-linecap="round"/>
                <path d="{{ \App\Support\StageMap::PATH }}" fill="none" stroke="rgb(var(--kl-primary) / .35)" stroke-opacity=".75" stroke-width="3" stroke-dasharray="4 12" stroke-linecap="round"/>
            </svg>

            @foreach($levels as $level)
                @php
                    $tier = $level['tier'];
                    $state = $level['current'] ? 'is-current' : ($level['completed'] ? 'is-done' : '');
                    $label = $tier ? __('games_progress.'.$tier->value) : __('games_progress.practice');
                    $title = ! $tier ? $label : ($level['unlocked']
                        ? __('games_progress.level_with_tier', ['level' => $level['number'], 'tier' => $label])
                        : __('game.level_locked_title', ['number' => $level['number']]).' ('.$label.')');
                    $tag = $level['unlocked'] ? 'a' : 'div';
                @endphp
                <{{ $tag }} @if($level['unlocked']) href="{{ $level['route'] }}{{ $embedded ? '#kl-game-board' : '' }}" @endif
                    class="ss-node {{ $level['unlocked'] ? 'is-open kl-focus' : 'is-locked' }} {{ $state }} {{ $embedded && $playing === $level['number'] ? 'is-playing' : '' }}"
                    style="left: {{ $level['left'] }}; top: {{ $level['top'] }};"
                    title="{{ $title }}" aria-label="{{ $title }}" data-stage="{{ $level['number'] }}"
                    @if($level['current']) aria-current="step" @endif>
                    <span class="ss-btn">
                        @if(!$tier)
                            <i class="ico ico-game-controller" aria-hidden="true"></i>
                        @elseif(!$level['unlocked'])
                            <i class="ico ico-lock-closed" aria-hidden="true"></i>
                        @else
                            {{ $level['number'] }}
                        @endif
                        @if($level['completed'])<span class="ss-check"><i class="ico ico-checkmark" aria-hidden="true"></i></span>@endif
                    </span>
                    <span class="ss-label {{ $tier ? 'is-'.$tier->value : '' }}">
                        @if($tier)
                            <i class="ico ico-{{ $tier->icon() }}" aria-hidden="true"></i>
                        @else
                            <img class="inline-block size-4 align-middle" src="{{ asset('assets/images/game/tutorial/cap.webp') }}" alt="" data-practice-icon>
                        @endif
                        {{ $label }}
                    </span>
                </{{ $tag }}>
            @endforeach

            @php($last = collect($levels)->last())
            @if($current)
                <div class="ss-here" style="left: {{ $current['left'] }}; top: {{ $current['top'] }};"><span></span></div>
            @endif
            @if($last)
                <i class="ico ico-flag ss-flag" style="left: {{ $last['left'] }}; top: {{ $last['top'] }};" role="img" aria-label="{{ __('game.finish') }}"></i>
            @endif
        </div>
        </div>
    </div>
</div>
