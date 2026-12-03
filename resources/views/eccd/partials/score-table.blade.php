@php $scores = $assessment->scores->keyBy('domain_id'); @endphp
<x-ui.table :caption="__('eccd_checklist.results')" :columns="[__('eccd_checklist.domain'), __('eccd_checklist.raw'), __('eccd_checklist.scaled')]">
    @foreach($domains as $domain)
        @php $score = $scores->get($domain->id); @endphp
        <tr>
            <th scope="row" class="font-medium">{{ __('eccd.domain_'.$domain->key) }}</th>
            <x-ui.table-cell :label="__('eccd_checklist.raw')">{{ $score?->raw ?? __('eccd_checklist.unknown') }}</x-ui.table-cell>
            <x-ui.table-cell :label="__('eccd_checklist.scaled')">{{ $score?->scaled ?? __('eccd_checklist.no_official_score') }}</x-ui.table-cell>
        </tr>
    @endforeach
    <tr class="bg-kl-surface-muted">
        <th scope="row" colspan="2">{{ __('eccd_checklist.sum') }}</th>
        <x-ui.table-cell :label="__('eccd_checklist.sum')" class="font-bold">{{ $assessment->sum_scaled ?? __('eccd_checklist.unknown') }}</x-ui.table-cell>
    </tr>
    <tr class="bg-kl-surface-muted">
        <th scope="row" colspan="2">{{ __('eccd_checklist.standard') }}</th>
        <x-ui.table-cell :label="__('eccd_checklist.standard')" class="font-bold">{{ $assessment->standard_score ?? ($assessment->sum_scaled === null ? __('eccd_checklist.unscaled') : __('eccd_checklist.no_official_score')) }}</x-ui.table-cell>
    </tr>
</x-ui.table>
<p class="mt-3 font-semibold">
    @if($assessment->interpretation)
        <x-records.label :token="\App\Support\RecordColors::token('band', $assessment->interpretation->range_label)">
            {{ __('eccd_checklist.source_text', ['text' => $assessment->interpretation->label]) }}
        </x-records.label>
    @else
        {{ __('eccd_checklist.no_interpretation') }}
    @endif
</p>
