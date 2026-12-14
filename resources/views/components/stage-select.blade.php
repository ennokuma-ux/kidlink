@props([
    'game',            // game slug, e.g. 'numbers'
    'topic',           // switcher topic, e.g. 'numbers'
    'lang',            // lang key prefix in lang/*/game.php, e.g. 'whats_missing'
    'levels' => [],
    'totalScore' => 0,
    'tagline' => null, // override for games whose tagline lives outside lang/game.php
    'childShell' => false,
])

@php
    $mapArt = config("kidlink.games.maps.{$topic}");
    $catalogGame = \App\Games\GameCatalog::game($game);
    $current = collect($levels)->firstWhere('current', true) ?? collect($levels)->first();
@endphp

@push('styles')
<style>
    @unless($childShell)
        * { font-family: 'Nunito', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Fredoka One', cursive; }
    @endunless

    .ss-page {
        --ss-accent: rgb(var(--kl-primary));
        --ss-dark: rgb(var(--kl-ink));
        min-height: 100vh;
    }
    .ss-header {
        background: rgb(var(--kl-surface));
        border-radius: 16px;
        padding: 16px 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.04);
        border: 1px solid rgb(var(--kl-border) / .35);
    }
    .ss-title-icon {
        display: inline-flex; align-items: center; justify-content: center;
        width: 44px; height: 44px; border-radius: 14px; color: var(--ss-dark);
        background: rgb(var(--kl-topic-{{ $topic }})); font-size: 1.6rem; flex: none;
    }
    .ss-points {
        background: rgb(var(--kl-surface)); border-radius: 9999px; padding: 8px 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08); font-weight: 700; color: rgb(var(--kl-ink));
    }
    .ss-back {
        display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px;
        background: rgb(var(--kl-surface)); border: 1px solid rgb(var(--kl-border) / .35); border-radius: 10px;
        font-weight: 700; font-size: 0.875rem; color: rgb(var(--kl-ink-muted)); transition: all .2s ease;
    }
    .ss-back:hover { border-color: rgb(var(--kl-primary)); color: rgb(var(--kl-primary)); background: rgb(var(--kl-surface-muted)); }

    .ss-map {
        position: relative;
        width: 100%;
        aspect-ratio: 12/7;
        border-radius: 24px;
        border: 4px solid rgb(var(--kl-topic-{{ $topic }}));
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0,0,0,0.12);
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
        width: clamp(36px, 4.4vw, 58px); height: clamp(36px, 4.4vw, 58px);
        border-radius: 50%; border: 4px solid rgb(var(--kl-surface)); color: rgb(var(--kl-on-primary));
        font-family: 'Fredoka One', cursive; font-size: clamp(1rem, 1.7vw, 1.45rem);
        box-shadow: 0 6px 14px rgba(0,0,0,0.25);
        transition: transform .2s ease;
    }
    .ss-node.is-open .ss-btn {
        background: rgb(var(--kl-primary));
    }
    .ss-node.is-open:hover .ss-btn { transform: scale(1.15); }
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
        background: rgb(var(--kl-surface-muted)); border-color: rgb(var(--kl-border) / .4); color: rgb(var(--kl-ink-muted)); box-shadow: 0 4px 10px rgba(0,0,0,0.12);
    }
    .ss-node.is-locked .ss-btn .ico { font-size: clamp(1rem, 1.8vw, 1.5rem); }
    @keyframes ssPulse {
        0%, 100% { box-shadow: 0 6px 14px rgba(0,0,0,0.25), 0 0 0 0 color-mix(in srgb, var(--ss-accent) 55%, transparent); }
        50%      { box-shadow: 0 6px 14px rgba(0,0,0,0.25), 0 0 0 12px color-mix(in srgb, var(--ss-accent) 0%, transparent); }
    }
    .ss-label {
        position: absolute; top: calc(100% + 3px); background: rgb(var(--kl-surface)); padding: 1px 6px; border-radius: 12px;
        font-size: 0.65rem; font-weight: 800; white-space: nowrap; color: var(--ss-dark);
        box-shadow: 0 2px 4px rgba(0,0,0,0.12);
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
        box-shadow: 0 0 14px color-mix(in srgb, var(--ss-accent) 60%, transparent), 0 4px 8px rgba(0,0,0,0.2);
        animation: ssBounce 1s ease-in-out infinite;
    }
    @keyframes ssBounce { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }

    /* Finish flag above the last level. */
    .ss-flag {
        position: absolute; z-index: 21; transform: translate(-12%, -190%);
        font-size: clamp(1.4rem, 2.4vw, 2rem); color: var(--ss-dark);
        filter: drop-shadow(0 2px 3px rgba(0,0,0,0.25)); pointer-events: none;
    }
    @media (max-width: 768px) {
        .ss-map { aspect-ratio: 4/3; }
        .ss-label { font-size: .56rem; }
        .ss-header .flex { flex-wrap: wrap; gap: .6rem; }
    }
    @media (max-width: 380px) {
        .ss-node[data-stage="4"] .ss-label { transform: translateX(-20%); }
    }
</style>
@endpush

{{-- Welcome mascot: Kido for boys, Linka for girls --}}
<x-mascot float bounce state="start" :size="230" />

@if($childShell)
    <x-child.game-header :game="$game" :level="$current['number'] ?? 0" :tier="$current['tier'] ?? null" stage-select>
        <x-game-audio />
    </x-child.game-header>
@endif

<div @class(['ss-page bg-kl-surface-muted p-4 md:p-8', 'kl-child-stage kl-child-topic-'.$topic => $childShell])>
    <div class="mx-auto max-w-7xl">
        @if($childShell)
            <div class="kl-child-card mb-5 flex flex-wrap items-center justify-between gap-3 p-4">
                <p class="text-sm text-kl-ink-muted">{{ $tagline ?? __('game.'.$lang.'_tagline') }}</p>
                <span class="kl-child-pill kl-child-tint">{{ __('game.score_label') }} {{ $totalScore }}</span>
            </div>
        @else
        <div class="mb-6 ss-header">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <a href="{{ route('student.home') }}" class="ss-back">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        {{ __('game.games') }}
                    </a>
                    <x-game-icon :game="$catalogGame" class="ss-title-icon" />
                    <div>
                        <h1 class="text-2xl font-bold text-kl-ink" style="font-family: 'Fredoka One', cursive;">{{ __('game.'.$lang.'_name') }}</h1>
                        <p class="text-sm text-kl-ink-muted">{{ $tagline ?? __('game.'.$lang.'_tagline') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="ss-points">
                        <span class="text-sm font-semibold text-kl-ink"><i class="ico ico-star text-kl-warning" aria-hidden="true"></i> {{ __('game.stars', ['score' => $totalScore ?? 0]) }}</span>
                    </div>
                    <x-game-audio />
                </div>
            </div>
        </div>
        @endif

        <x-games-switcher :topic="$topic" :current="$game" />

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
                <{{ $tag }} @if($level['unlocked']) href="{{ $level['route'] }}" @endif
                    class="ss-node {{ $level['unlocked'] ? 'is-open kl-focus' : 'is-locked' }} {{ $state }}"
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
