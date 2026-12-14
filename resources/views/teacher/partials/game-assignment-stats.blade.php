<p class="mt-1 text-sm text-kl-ink-muted">
    {{ trans_choice('cdw.game_classes', $game['classes']) }} &middot;
    {{ trans_choice('cdw.game_individuals', $game['individuals']) }}
</p>
<p class="mt-1 text-sm text-kl-ink-muted">
    @if($game['level'] !== null)
        {{ trans_choice('cdw.game_played', $game['played']) }} &middot;
        {{ __('cdw.highest_level', ['level' => $game['level']]) }}
    @else
        {{ __('cdw.no_game_scores') }}
    @endif
</p>
