@props(['topic', 'current'])

@php
    $games = \App\Games\GameCatalog::gamesForTopic($topic);
    $switcherStudent = \App\Models\Student::where('user_id', auth()->id())->first();
    if ($switcherStudent) {
        $allowedSlugs = \App\Support\GameAssignmentAccess::slugsFor($switcherStudent);
        $games = array_values(array_filter($games, fn ($g) => in_array($g['slug'], $allowedSlugs, true) || $g['slug'] === $current));
    }
@endphp

@if(count($games))
<div class="mb-5">
    <p class="mb-2 text-xs font-extrabold uppercase tracking-widest text-kl-ink-muted">{{ __('game.switch_label') }}</p>
    <div class="flex flex-wrap items-center gap-2">
        @foreach($games as $game)
            @if($game['slug'] === $current)
                <span class="inline-flex items-center gap-2 rounded-full border-2 border-kl-primary px-3 py-1.5 text-sm font-extrabold text-kl-ink" style="background-color: rgb(var(--kl-topic-{{ $topic }}));" aria-current="page">
                    <x-game-icon :game="$game" class="size-8" />
                    {{ $game['name'] }}
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                </span>
            @else
                <a href="{{ route('student.games.' . $game['slug'] . '.stage-select') }}"
                   class="kl-focus inline-flex items-center gap-2 rounded-full border-2 border-kl-border/45 bg-kl-surface px-3 py-1.5 text-sm font-extrabold text-kl-ink transition hover:border-kl-primary hover:bg-kl-surface-muted">
                    <x-game-icon :game="$game" class="size-8" />
                    {{ $game['name'] }}
                </a>
            @endif
        @endforeach
    </div>
</div>
@endif
