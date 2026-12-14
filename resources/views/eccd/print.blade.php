<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $evaluation->instrument->label() }} | {{ $student->name }}</title>
    <x-theme-tokens />
    <x-brand-icon />
    <link rel="stylesheet" href="{{ \App\Support\Asset::v('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::v('css/tailwind.css') }}">
    <style>
        .eccd-print table { width: 100%; border-collapse: collapse; }
        .eccd-print th, .eccd-print td { border: 1px solid rgb(var(--kl-border)); padding: .35rem; vertical-align: top; }
        .eccd-print dt { font-weight: 600; }
        .eccd-print dd { margin: 0 0 .75rem; overflow-wrap: anywhere; }
        .eccd-print thead { display: table-header-group; }
        .eccd-print .eccd-checklist-table { table-layout: fixed; }
        .eccd-print .eccd-checklist-table th:first-child { width: 40%; }
        .eccd-print .eccd-checklist-table td { overflow-wrap: anywhere; }
        .eccd-print .eccd-chart-figure { break-inside: avoid; }
        @page { size: A4 landscape; margin: 12mm; }
        @media print {
            .eccd-print { max-width: none; padding: 0; font: 10pt/1.35 system-ui, sans-serif; color: rgb(var(--kl-ink)); }
            .eccd-print-toolbar { display: none; }
            .eccd-print-section { break-before: page; }
            .eccd-print h2, .eccd-print h3, .eccd-print caption { break-after: avoid; }
            .eccd-print tr, .eccd-print .eccd-note { break-inside: avoid; }
            .eccd-print .eccd-chart-scroll { overflow: visible; }
            .eccd-print .eccd-chart { min-width: 0; max-height: 125mm; }
            .eccd-print * { box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-kl-background font-sans text-kl-ink print:bg-kl-surface">
<main class="eccd-print mx-auto max-w-6xl space-y-8 px-4 py-6">
    <div class="eccd-print-toolbar flex flex-wrap gap-3 rounded-2xl border border-kl-border-soft bg-kl-surface p-3 print:hidden" data-no-print>
        <x-ui.button variant="secondary" :href="route('eccd.evaluations.results', $evaluation)">{{ __('eccd_checklist.results') }}</x-ui.button>
        <x-ui.button onclick="window.print()">{{ __('eccd_checklist.print_action') }}</x-ui.button>
    </div>

    <section class="rounded-3xl border border-kl-border-soft bg-kl-surface p-4 sm:p-7 print:rounded-none print:border-0 print:p-0" aria-labelledby="profile-title">
        <h1 class="text-2xl font-bold">{{ __('eccd_checklist.source_text', ['text' => $booklet->title]) }}</h1>
        <h2 id="profile-title" class="mt-5 text-xl font-bold">{{ __('eccd_checklist.source_text', ['text' => $profile['title']]) }}</h2>
        <p class="my-3 text-sm">{{ __('eccd_checklist.record_profile_date', ['date' => $evaluation->tested_on->toDateString()]) }}</p>
        <dl class="grid grid-cols-2 gap-x-6 sm:grid-cols-3">
            @foreach($profile['fields'] as $field)
                <div>
                    <dt>{{ __('eccd_checklist.source_text', ['text' => $field['label']]) }}</dt>
                    <dd>{{ $profile['values'][$field['key']] ?? __('eccd_checklist.unknown') }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="eccd-print-section space-y-5 rounded-3xl border border-kl-border-soft bg-kl-surface p-4 sm:p-7 print:rounded-none print:border-0 print:p-0" aria-labelledby="checklist-title">
        <h2 id="checklist-title" class="text-xl font-bold">{{ __('eccd_checklist.checklist') }}</h2>
        <p class="text-sm">{{ __('eccd_checklist.checklist_legend') }}</p>
        @foreach($domains as $domain)
            <div>
                <h3 class="mb-2 text-lg font-bold">{{ __('eccd.domain_'.$domain->key) }}</h3>
                <table class="eccd-checklist-table text-sm">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('eccd_checklist.observation') }}</th>
                            @foreach($assessments as $assessment)
                                <th scope="col">
                                    {{ __('eccd_checklist.evaluation_number', ['number' => $assessment->bookletSequence()]) }}
                                    <br><time datetime="{{ $assessment->tested_on->toDateString() }}">{{ $assessment->tested_on->toDateString() }}</time>
                                    <br>{{ __('eccd_checklist.age_value', ['years' => $assessment->age_years, 'months' => $assessment->age_months, 'days' => $assessment->age_days]) }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($domain->items as $item)
                            @if($item->section && ($loop->first || $item->section !== $domain->items[$loop->index - 1]->section))
                                <tr class="bg-kl-surface-muted"><th colspan="{{ $assessments->count() + 1 }}">{{ $item->section->label() }}</th></tr>
                            @endif
                            <tr>
                                <th scope="row" class="text-left font-normal">{{ $item->number }}. {{ __('eccd_checklist.source_text', ['text' => $item->text]) }}</th>
                                @foreach($assessments as $assessment)
                                    @php $response = $marks[$assessment->id]->get($item->id); @endphp
                                    <td>
                                        @if($response)
                                            <span title="{{ $response->mark->label() }}" class="font-semibold">{{ $response->mark->symbol() }}</span>
                                            @if($response->comment)
                                                <p class="whitespace-pre-line text-xs">{{ $response->comment }}</p>
                                            @endif
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </section>

    <section class="eccd-print-section space-y-4 rounded-3xl border border-kl-border-soft bg-kl-surface p-4 sm:p-7 print:rounded-none print:border-0 print:p-0" aria-labelledby="notes-title">
        <h2 id="notes-title" class="text-xl font-bold">{{ __('eccd_checklist.source_text', ['text' => $notes['title']]) }}</h2>
        @foreach($assessments as $assessment)
            <article class="eccd-note">
                <h3 class="mb-3 font-bold">{{ __('eccd_checklist.evaluation_number', ['number' => $assessment->bookletSequence()]) }}</h3>
                <dl class="grid grid-cols-2 gap-x-6">
                    @foreach($notes['fields'] as $field)
                        <div>
                            <dt>{{ __('eccd_checklist.source_text', ['text' => $field['label']]) }}</dt>
                            <dd class="whitespace-pre-line">{{ match ($field['key']) {
                                'examiner_name' => $assessment->examiner_name,
                                'date_administered' => $assessment->tested_on->toDateString(),
                                'place_administered' => $assessment->place,
                                default => $assessment->examiner_notes[$field['key']] ?? '',
                            } }}</dd>
                        </div>
                    @endforeach
                </dl>
            </article>
        @endforeach
    </section>

    <section class="eccd-print-section space-y-5 rounded-3xl border border-kl-border-soft bg-kl-surface p-4 sm:p-7 print:rounded-none print:border-0 print:p-0" aria-labelledby="results-title">
        <h2 id="results-title" class="text-xl font-bold">{{ __('eccd_checklist.results') }}</h2>
        @foreach($assessments as $assessment)
            <article class="eccd-note">
                <h3 class="mb-2 font-bold">{{ __('eccd_checklist.evaluation_number', ['number' => $assessment->bookletSequence()]) }}</h3>
                @include('eccd.partials.score-table')
                @if($assessment->needs_referral)
                    <p class="mt-2 font-semibold">{{ __('eccd_checklist.referral') }}</p>
                @endif
            </article>
        @endforeach
        @include('eccd.partials.charts')
    </section>
</main>
</body>
</html>
