@props(['game', 'title' => null, 'level' => 0, 'tier' => null, 'stageSelect' => false])

@php
    $student = request()->attributes->get('gameStudent');
    $back = route('student.home');
    $catalogGame = \App\Games\GameCatalog::game($game);
@endphp

<header class="bg-kl-surface" data-child-game-header>
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-5 gap-y-3 px-4 py-4 sm:px-6">
        <div class="flex min-w-0 flex-wrap items-center gap-3 sm:gap-4">
            @if($stageSelect)
                <x-brand-logo size="h-10" />
            @endif
            <x-ui.button :href="$back" variant="secondary" size="sm" data-game-map-link>
                <x-icon name="arrow-forward" class="size-4 rotate-180" /> {{ __('child_game.back_to_games') }}
            </x-ui.button>
            <div class="flex min-w-0 items-center gap-3">
                <x-mascot :size="44" circle state="happy" class="kl-child-avatar border-kl-border" aria-hidden="true" />
                <div class="min-w-0">
                    <h1 class="text-xl font-bold sm:text-2xl">{{ $title ?? \App\Games\GameCatalog::childTitle(\App\Games\GameCatalog::game($game)) }}</h1>
                    <p class="text-sm text-kl-ink-muted">{{ __('child_game.playing_as', ['name' => $student?->name]) }}</p>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="kl-child-pill border border-kl-brand-yellow bg-kl-warning-container text-kl-on-warning-container" data-child-level>
                @if($tier)
                    <i class="ico ico-{{ $tier->icon() }}" aria-hidden="true"></i>
                    {{ __('games_progress.level_with_tier', ['level' => $level, 'tier' => __('games_progress.'.$tier->value)]) }}
                @else
                    <img class="size-4" src="{{ asset('assets/images/game/tutorial/cap.webp') }}" alt="">
                    {{ __('games_progress.practice') }}
                @endif
            </span>
            {{ $slot }}
        </div>
    </div>
    <x-ui.rainbow class="kl-child-rainbow" />
</header>
@if(! $stageSelect && isset($stageMap))
    <x-stage-select embedded :game="$game" :topic="$catalogGame['topic']" lang="" :levels="$stageMap['levels']"
        :total-score="$stageMap['score']" :playing="$stageMap['playing']" />
    <div id="kl-game-board" class="scroll-mt-2" data-game-board-anchor></div>
@endif
