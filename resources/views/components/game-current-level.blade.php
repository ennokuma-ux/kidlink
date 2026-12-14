@props(['game', 'level'])

@php($tier = $level > 0 ? app(\App\Games\GameLevels::class)->level($game, $level)->tier : null)

<span class="mt-1 block text-xs font-semibold normal-case text-kl-ink-muted">
    @if($tier)
        <i class="ico ico-{{ $tier->icon() }}" aria-hidden="true"></i>
        {{ __('games_progress.level_with_tier', ['level' => $level, 'tier' => __('games_progress.'.$tier->value)]) }}
    @else
        {{ __('games_progress.practice') }}
    @endif
</span>
