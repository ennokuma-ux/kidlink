<x-ui.card id="evaluation-{{ $evaluation->id }}" class="space-y-4">
    <div class="space-y-1">
        <h3 class="font-semibold">
            {{ $evaluation->term ? __('eccd_terms.evaluation_heading', ['term' => $evaluation->term->label(), 'year' => $evaluation->term->schoolYear->label]) : __('eccd_terms.legacy') }}
        </h3>
        <p class="text-sm text-kl-ink-muted">
            <time datetime="{{ $evaluation->tested_on->toDateString() }}">{{ $evaluation->tested_on->toDateString() }}</time>
            <span> · {{ $evaluation->instrument->label() }}</span>
            <span> · {{ __('eccd_checklist.examiner') }} {{ $evaluation->examiner_name }}</span>
            @if($evaluation->is_term_recheck)
                <x-ui.badge variant="info">{{ __('eccd_terms.recheck') }}</x-ui.badge>
            @endif
        </p>
    </div>
    <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
        <div>
            <dt class="text-kl-ink-muted">{{ __('eccd_checklist.standard') }}</dt>
            <dd class="font-semibold">{{ $evaluation->standard_score ?? __('eccd_checklist.no_official_score') }}</dd>
        </div>
        <div>
            <dt class="text-kl-ink-muted">{{ __('eccd_checklist.interpretation') }}</dt>
            <dd class="font-semibold">{{ $evaluation->interpretation?->label ?? __('eccd_checklist.no_interpretation') }}</dd>
        </div>
    </dl>
    <div class="space-y-1 rounded-xl bg-kl-surface-muted p-3">
        <h4 class="font-semibold">{{ __('eccd_terms.what_means') }}</h4>
        <p>{{ $summary['summary'] }}</p>
    </div>
    <x-ui.table :caption="__('eccd_checklist.scaled_chart')" :columns="[__('eccd_checklist.domain'), __('eccd_checklist.scaled'), __('eccd_checklist.interpretation')]">
        @foreach($summary['domains'] as $domain)
            <tr>
                <x-ui.table-cell :label="__('eccd_checklist.domain')">{{ $domain['name'] }}</x-ui.table-cell>
                <x-ui.table-cell :label="__('eccd_checklist.scaled')">{{ $domain['score'] ?? __('eccd_checklist.no_official_score') }}</x-ui.table-cell>
                <x-ui.table-cell :label="__('eccd_checklist.interpretation')">{{ $domain['band'] ?? __('eccd_checklist.no_interpretation') }}</x-ui.table-cell>
            </tr>
        @endforeach
    </x-ui.table>
    @if($summary['overall'] || $summary['domains'])
        <details>
            <summary class="kl-focus cursor-pointer rounded-lg font-semibold">{{ __('eccd_terms.at_home') }}</summary>
            <div class="mt-3 grid gap-3 md:grid-cols-2">
                @if($summary['overall'])
                    @include('eccd.partials.home-activities', ['title' => __('eccd_terms.overall'), 'wording' => $summary['overall'], 'showMeaning' => false])
                @endif
                @foreach($summary['domains'] as $domain)
                    @if($domain['text'])
                        @include('eccd.partials.home-activities', ['title' => $domain['name'], 'wording' => $domain['text'], 'showMeaning' => true])
                    @endif
                @endforeach
            </div>
        </details>
    @endif
</x-ui.card>
