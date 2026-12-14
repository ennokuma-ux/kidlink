{{-- Level progression result. Rendered inside the card and on its own by DashboardController::partial(). --}}
<p class="text-xs text-kl-ink-muted mb-4">
    @if($levelStudent)
        {{ __('analytics.lpm_subtitle_selected', ['name' => $levelStudent->first_name]) }}
    @else
        {{ __('analytics.lpm_subtitle_cohort') }}
    @endif
</p>
@if($levelStudent)
@php
    $totalLevels = 0;
    foreach (array_keys($levelProgress) as $game) {
        $totalLevels = max($totalLevels, count(app(\App\Games\GameLevels::class)->game($game)->levels));
    }
@endphp
<div class="overflow-x-auto">
    <table class="w-full min-w-[720px]">
        <thead class="bg-kl-table-head">
            <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold text-kl-ink uppercase">{{ __('analytics.th_game') }}</th>
                @for($l = 1; $l <= $totalLevels; $l++)
                    <th class="px-3 py-3 text-center text-xs font-semibold text-kl-ink uppercase">L{{ $l }}</th>
                @endfor
            </tr>
        </thead>
        <tbody class="divide-y divide-kl-border-soft">
            @foreach($levelProgress as $game => $levels)
            <tr class="hover:bg-kl-table-head transition">
                <td class="px-4 py-3 font-medium text-kl-ink capitalize">
                    {{ $game }}
                    <x-game-current-level :game="$game" :level="$currentGameLevels[$game]['level'] ?? 0" />
                </td>
                @for($l = 1; $l <= $totalLevels; $l++)
                    <td class="px-3 py-3 text-center">
                        @php $count = $levels[$l] ?? 0; @endphp
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-xs font-bold
                            {{ $count === 0 ? 'bg-kl-surface-muted text-kl-ink-muted' : ($count >= 5 ? 'bg-kl-brand-green text-kl-ink' : 'bg-kl-success-container text-kl-success') }}">
                            {{ $count }}
                        </span>
                    </td>
                @endfor
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@else
    <p class="py-8 text-center text-sm text-kl-ink-muted">{{ __('analytics.lpm_pick') }}</p>
@endif
