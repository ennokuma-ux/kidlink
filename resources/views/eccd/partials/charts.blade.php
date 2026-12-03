<section class="space-y-4">
    <h2 class="text-xl font-bold">{{ __('eccd_checklist.scaled_chart') }}</h2>
    @foreach($assessments as $assessment)
        <figure class="eccd-chart-figure rounded-xl border border-kl-border/40 p-3">
            <figcaption class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <strong>{{ __('eccd_checklist.evaluation_number', ['number' => $assessment->bookletSequence()]) }}</strong>
                <time datetime="{{ $assessment->tested_on->toDateString() }}">{{ $assessment->tested_on->toDateString() }}</time>
                <span>{{ __('eccd_checklist.age_value', ['years' => $assessment->age_years, 'months' => $assessment->age_months, 'days' => $assessment->age_days]) }}</span>
            </figcaption>
            @include('eccd.partials.chart', ['chart' => $profiles[$assessment->id], 'chartLabel' => __('eccd_checklist.scaled_chart')])
        </figure>
    @endforeach
</section>

<section class="eccd-chart-figure space-y-3">
    <h2 class="text-xl font-bold">{{ __('eccd_checklist.standard_chart') }}</h2>
    @if($standardChart['points'] === [])
        <p class="text-sm text-kl-ink-muted">{{ __('eccd_checklist.no_chart') }}</p>
    @endif
    @include('eccd.partials.chart', ['chart' => $standardChart, 'chartLabel' => __('eccd_checklist.standard_chart')])
</section>
