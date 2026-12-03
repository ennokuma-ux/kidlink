<section class="space-y-4" aria-labelledby="child-progress-heading">
    <h2 id="child-progress-heading" class="text-xl font-bold">{{ __('eccd_terms.progress') }}</h2>
    @foreach($progress['charts'] as $yearLabel => $chart)
        <x-ui.card class="space-y-3">
            <h3 class="font-semibold">{{ __('eccd_terms.chart_for_year', ['year' => $yearLabel]) }}</h3>
            @if($chart['points'] === [])
                <p class="text-sm text-kl-ink-muted">{{ __('eccd_checklist.no_chart') }}</p>
            @endif
            @include('eccd.partials.chart', ['chartLabel' => __('eccd_terms.chart_for_year', ['year' => $yearLabel])])
        </x-ui.card>
    @endforeach
    @forelse($progress['evaluations'] as $evaluation)
        @include('eccd.partials.published-summary', ['summary' => $progress['details'][$evaluation->id]])
    @empty
        <x-ui.card><x-ui.empty-state :message="__('eccd_checklist.no_finalized')" /></x-ui.card>
    @endforelse
    <x-school-year.pagination :paginator="$progress['evaluations']" />
</section>
<x-ui.card class="space-y-3">
    <h2 class="text-xl font-bold">{{ __('eccd_terms.game_progress') }}</h2>
    <x-ui.table :caption="__('eccd_terms.game_progress')" :columns="[__('eccd_terms.topic'), __('eccd_terms.accuracy'), __('eccd_terms.current_tier')]">
        @foreach($progress['games'] as $topic => ['accuracy' => $accuracy, 'tier' => $tier])
            <tr>
                <x-ui.table-cell :label="__('eccd_terms.topic')">{{ __('eccd_terms.topics.'.$topic) }}</x-ui.table-cell>
                <x-ui.table-cell :label="__('eccd_terms.accuracy')">
                    {{ $accuracy === null ? __('eccd_terms.no_scored_games') : __('eccd_terms.accuracy_value', ['accuracy' => $accuracy]) }}
                </x-ui.table-cell>
                <x-ui.table-cell :label="__('eccd_terms.current_tier')">{{ $tier === null ? __('eccd_terms.no_tier') : __('games_progress.'.$tier->value) }}</x-ui.table-cell>
            </tr>
        @endforeach
    </x-ui.table>
</x-ui.card>
