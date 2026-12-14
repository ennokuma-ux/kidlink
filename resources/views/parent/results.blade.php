@extends('layouts.parent')

@section('title', __('parent_ui.results_title'))
@section('page-title', __('parent_ui.results_title'))
@section('page-subtitle', __('parent_ui.child_results', ['name' => $child->first_name]))

@section('content')
@php
    $columns = [__('parent_ui.game_or_activity'), __('eccd_checklist.date'), __('parent_ui.score')];
    $strongest = ($assessment['domains'] ?? collect())->whereNotNull('score')->sortByDesc('score')->first();
@endphp
<div class="space-y-6">
    <x-parent.child-switcher :children="$children" :child="$child" :search="$childSearch" />
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-ui.stat :title="__('parent_ui.eccd_result')" :value="$assessment['band']?->label ?? __('parent_ui.not_assessed')" icon="trophy" variant="violet" />
        <x-ui.stat :title="__('parent_ui.strongest_domain')" :subtitle="$strongest['name'] ?? null"
            :value="$strongest['score'] ?? __('design.not_available')" icon="star" mono>
            @if($strongest && $strongest['band'])
                <x-slot:badge>{{ $strongest['band'] }}</x-slot:badge>
            @endif
        </x-ui.stat>
        <x-ui.stat :title="__('parent_ui.games_completed')" :value="$completedGames" icon="game-controller" mono
            :detail="__('parent_ui.completed_levels_count', ['count' => $stats->levels])" />
    </div>

    <x-ui.card :title="__('parent_ui.activity_game_scores')" class="space-y-4">
        @if((int) $stats->levels > 0)
            <div class="flex flex-wrap gap-2" data-ajax-filter-scope>
                <x-ui.button size="sm" :variant="$game === '' ? 'info' : 'secondary'"
                    :href="route('parent.results.index', ['child_id' => $child->id])">{{ __('parent_ui.filter_all') }}</x-ui.button>
                @foreach($byGame as $row)
                    <x-ui.button size="sm" :variant="$game === $row->game_type ? 'info' : 'secondary'"
                        :href="route('parent.results.index', ['child_id' => $child->id, 'game' => $row->game_type])">{{ \App\Games\ParentGameResults::title($row->game_type) }}</x-ui.button>
                @endforeach
            </div>
        @endif
        <x-ui.table :columns="$columns" :caption="__('parent_ui.recent_game_scores')" :is-empty="$history->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('parent_ui.no_game_scores', ['name' => $child->first_name])" /></x-slot:empty>
            @foreach($history as $item)
                <tr>
                    <x-ui.table-cell :label="$columns[0]">
                        <p class="font-semibold">{{ $item['game'] }} · {{ __('parent_ui.level_label', ['n' => $item['level']]) }}</p>
                        <p class="mt-1 text-xs text-kl-ink-muted">
                            {{ __('parent_ui.score_of', ['score' => $item['score'], 'total' => $item['total']]) }}
                            · {{ trans_choice('parent_ui.mistakes_count', $item['mistakes'], ['count' => $item['mistakes']]) }}
                            @if($item['time']) · {{ $item['time'] }} @endif
                        </p>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[1]" mono>
                        <time datetime="{{ $item['played_at']?->toDateString() }}">{{ $item['played_at']?->translatedFormat('M j, Y') }}</time>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[2]">
                        <x-parent.score-pill :score="$item['accuracy']" percent />
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$history" />

        <h3 class="text-lg font-semibold">{{ __('parent_ui.classroom_scores') }}</h3>
        <x-ui.table :columns="$columns" :caption="__('parent_ui.classroom_scores')" :is-empty="$activityResults->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('parent_ui.no_scored_activities')" /></x-slot:empty>
            @foreach($activityResults as $item)
                <tr>
                    <x-ui.table-cell :label="$columns[0]">{{ $item->activity?->title ?? __('parent_ui.activity_fallback') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[1]" mono>
                        <time datetime="{{ $item->created_at?->toDateString() }}">{{ $item->created_at?->translatedFormat('M j, Y') }}</time>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[2]"><x-parent.score-pill :score="(int) round($item->score)" /></x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$activityResults" />
    </x-ui.card>

    <x-ui.card :title="__('eccd_checklist.scaled_chart')">
        @if($assessment && $assessment['chart']['points'] !== [])
            <p class="mb-4 text-sm text-kl-ink-muted">
                {{ $assessment['evaluation']->instrument->label() }} ·
                <time datetime="{{ $assessment['evaluation']->tested_on->toDateString() }}">{{ $assessment['evaluation']->tested_on->translatedFormat('M j, Y') }}</time>
            </p>
            <div @class(['grid gap-4', '2xl:grid-cols-2' => $assessment['terms']->isNotEmpty()])>
                <figure class="min-w-0 rounded-2xl bg-kl-surface-muted p-4">
                    <figcaption class="mb-3 font-semibold">{{ __('parent_ui.domain_score_line') }}</figcaption>
                    @include('eccd.partials.chart', ['chart' => $assessment['chart'], 'chartLabel' => __('parent_ui.domain_score_line')])
                </figure>
                @if($assessment['terms']->isNotEmpty())
                    <figure class="min-w-0 rounded-2xl bg-kl-surface-muted p-4">
                        <figcaption class="mb-3 font-semibold">{{ __('parent_ui.term_score_bars') }}</figcaption>
                        <div class="overflow-x-auto">
                            <div class="relative h-72 min-w-[30rem]">
                                <canvas id="parent-term-scores" role="img" aria-label="{{ __('parent_ui.term_score_bars') }}"></canvas>
                            </div>
                        </div>
                        <details class="mt-3 text-sm">
                            <summary class="kl-focus cursor-pointer font-semibold">{{ __('parent_ui.term_score_values') }}</summary>
                            @php($scoreColumns = [__('eccd_checklist.domain'), ...$assessment['terms']->pluck('label')->all()])
                            <x-ui.table :columns="$scoreColumns" :caption="__('parent_ui.term_score_values')" class="mt-3">
                                @foreach($assessment['domains'] as $index => $domain)
                                    <tr>
                                        <x-ui.table-cell :label="$scoreColumns[0]">{{ $domain['name'] }}</x-ui.table-cell>
                                        @foreach($assessment['terms'] as $term)
                                            <x-ui.table-cell :label="$term['label']" mono>{{ $term['values'][$index] ?? __('design.not_available') }}</x-ui.table-cell>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </x-ui.table>
                        </details>
                    </figure>
                @endif
            </div>
        @else
            <x-ui.empty-state :message="__($assessment ? 'eccd_checklist.no_chart' : 'eccd_checklist.no_finalized')" />
        @endif
    </x-ui.card>

    @if((int) $stats->levels > 0)
        <x-ui.card :title="__('parent_ui.by_game')" class="space-y-4">
            <dl class="flex flex-wrap gap-4 text-sm">
                <div><dt>{{ __('parent_ui.stat_avg_accuracy') }}</dt><dd class="font-mono font-semibold">{{ $stats->average }}%</dd></div>
                <div><dt>{{ __('parent_ui.label_excellent') }}</dt><dd><x-ui.badge variant="success">{{ $stats->excellent }}</x-ui.badge></dd></div>
                <div><dt>{{ __('parent_ui.label_good') }}</dt><dd><x-ui.badge variant="info">{{ $stats->good }}</x-ui.badge></dd></div>
                <div><dt>{{ __('parent_ui.label_needs_work') }}</dt><dd><x-ui.badge variant="warning">{{ $stats->needs_work }}</x-ui.badge></dd></div>
                <div><dt>{{ __('parent_ui.stat_best_game') }}</dt><dd class="font-semibold">{{ \App\Games\ParentGameResults::title($byGame->sortByDesc('accuracy')->first()->game_type) }}</dd></div>
            </dl>
            @php($gameColumns = [__('parent_ui.col_game'), __('parent_ui.col_levels'), __('parent_ui.col_highest_level'), __('parent_ui.col_mistakes'), __('parent_ui.col_accuracy')])
            <x-ui.table :columns="$gameColumns" :caption="__('parent_ui.by_game')">
                @foreach($byGame as $row)
                    <tr>
                        <x-ui.table-cell :label="$gameColumns[0]">{{ \App\Games\ParentGameResults::title($row->game_type) }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$gameColumns[1]" mono>{{ $row->levels }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$gameColumns[2]" mono>{{ $row->highest_level }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$gameColumns[3]" mono>{{ $row->mistakes ?? 0 }}</x-ui.table-cell>
                        <x-ui.table-cell :label="$gameColumns[4]" mono>
                            <div class="flex items-center gap-2">
                                <progress class="kl-progress h-2 w-20 rounded-full bg-kl-info-container [--kl-progress:var(--kl-brand-blue)]" value="{{ $row->accuracy }}" max="100"
                                    aria-label="{{ __('parent_ui.col_accuracy') }}"></progress>
                                <span>{{ $row->accuracy }}%</span>
                            </div>
                        </x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</div>
@endsection

@if($assessment && $assessment['chart']['points'] !== [] && $assessment['terms']->isNotEmpty())
    @push('scripts')
        <script src="{{ \App\Support\Asset::v('js/chart.umd.min.js') }}"></script>
        <script data-page-script>
            {
                // Keeps each domain the same theme color across all published terms.
                const colors = @js(array_column($assessment['chart']['columns'], 'color'));
                const terms = @js($assessment['terms']);
                const ink = @js(config('kidlink.theme.adult.ink'));
                const minimum = @js(config('kidlink.parent.term_chart_min_opacity'));
                // Shades older terms lighter so the newest term stands out in each domain group.
                const shade = (color, index) => color + Math.round((minimum + (1 - minimum) * (index + 1) / terms.length) * 255).toString(16).padStart(2, '0');
                new Chart(document.getElementById('parent-term-scores'), {
                    type: 'bar',
                    data: {
                        labels: @js($assessment['domains']->pluck('name')),
                        datasets: terms.map(
                            // Builds one bar series per published term in the domain colors.
                            (term, index) => ({
                                label: term.label,
                                data: term.values,
                                backgroundColor: colors.map(color => shade(color, index)),
                                borderColor: colors,
                                borderWidth: 1,
                                borderRadius: 3
                            })
                        )
                    },
                    options: {
                        maintainAspectRatio: false,
                        color: @js(config('kidlink.theme.adult.ink-muted')),
                        plugins: {
                            legend: {
                                labels: {
                                    // Shows each term as a neutral swatch at its shade, since bar colors mark domains.
                                    generateLabels: chart => chart.data.datasets.map((dataset, index) => ({
                                        text: dataset.label, fillStyle: shade(ink, index), strokeStyle: ink, lineWidth: 1,
                                        datasetIndex: index, hidden: !chart.isDatasetVisible(index)
                                    }))
                                }
                            }
                        },
                        scales: { y: { beginAtZero: true, max: @js($assessment['maximum']), ticks: { precision: 0 } } }
                    }
                });
            }
        </script>
    @endpush
@endif
