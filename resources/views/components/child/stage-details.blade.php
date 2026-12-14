@props(['game', 'levelData', 'practice', 'score' => 0, 'mistakes' => 0])

<aside class="flex flex-wrap items-start justify-between gap-3 text-sm text-kl-ink-muted">
    <div>
        <p class="font-bold text-kl-ink">{{ $levelData['title'] }}</p>
        <p>{{ $levelData['description'] }}</p>
        @unless($practice)<x-game-stage-help :game="$game" />@endunless
    </div>
    @if($practice)
        <span id="scoreDisplay" hidden>0</span><span id="mistakesDisplay" hidden>0</span>
    @else
        <div class="flex flex-wrap gap-2">
            <span class="kl-child-pill bg-kl-surface-muted">
                {{ __('game.score_label') }} <span id="scoreDisplay">{{ $score }}</span> / {{ $levelData['questions'] }}
            </span>
            <span class="kl-child-pill bg-kl-surface-muted">
                {{ __('game.mistakes_label') }} <span id="mistakesDisplay">{{ $mistakes }}</span>
            </span>
        </div>
    @endif
</aside>
