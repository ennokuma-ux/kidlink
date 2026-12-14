<x-ui.card id="eccd-roster-charts" :title="__('cdw.charts')" :subtitle="$term?->label()">
    <form method="GET" action="{{ route('teacher.eccd.index') }}#eccd-roster-charts" class="mb-5 flex flex-wrap items-end gap-3">
        @foreach($rosterFilters as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <input type="hidden" name="page" value="{{ $children->currentPage() }}">
        <x-records.child-picker name="chart_child" :selected="$chartChild" :label="__('cdw.chart_child')" />
        @if($scoreProfile)
            <x-ui.button variant="secondary" :href="route('eccd.evaluations.results', $scoreProfile['evaluation'])">{{ __('cdw.chart_results') }}</x-ui.button>
        @endif
    </form>
    @if($scoreProfile)
        <div class="grid gap-4 2xl:grid-cols-2">
            <figure class="min-w-0 rounded-3xl border border-kl-border-soft bg-kl-background p-4">
                <figcaption class="mb-3 font-semibold">{{ __('cdw.line_chart') }}</figcaption>
                @include('eccd.partials.chart', ['chart' => $scoreProfile['plot'], 'chartLabel' => __('cdw.line_chart')])
            </figure>
            <figure class="min-w-0 rounded-3xl border border-kl-border-soft bg-kl-background p-4">
                <figcaption class="mb-3 font-semibold">{{ __('cdw.bar_chart') }}</figcaption>
                @include('eccd.partials.chart', ['chart' => $scoreProfile['plot'], 'chartLabel' => __('cdw.bar_chart'), 'bars' => true])
            </figure>
        </div>
    @else
        <x-ui.empty-state :message="__('cdw.no_term_chart')" />
    @endif
</x-ui.card>
