@extends(auth()->user()->role === 'super_admin' ? 'layouts.admin' : 'layouts.teacher')

@section('title', __('eccd_checklist.title'))
@section('page-title', __('eccd_checklist.title'))
@section('page-subtitle', $student->name)

@section('content')
<div class="mx-auto max-w-6xl space-y-7">
    <div class="flex flex-wrap items-center justify-between gap-4">
        @include('eccd.partials.child-heading', ['subtitle' => __('eccd_checklist.title')])
        @if($year)
            @can('start', [\App\Modules\Eccd\Models\EccdEvaluation::class, $student])
                <x-ui.button :href="route('children.eccd.create', $student)">{{ __('eccd_checklist.start') }}</x-ui.button>
            @endcan
        @endif
    </div>
    <x-profiling.child-nav :student="$student" />
    @include('eccd.partials.feedback')
    @if($termStatuses !== [])
        <x-ui.card class="space-y-3">
            <x-ui.page-header :title="__('eccd_terms.title')" />
            @include('eccd.partials.term-statuses', ['entries' => $termStatuses])
        </x-ui.card>
    @endif
    <x-ui.card>
        <div class="overflow-x-auto">
            <x-ui.table :caption="__('eccd_checklist.title')" :is-empty="$evaluations->isEmpty()"
                :columns="[__('eccd_checklist.instrument'), __('eccd_terms.assessment_term'), __('eccd_checklist.evaluation'), __('eccd_checklist.date'), __('eccd_checklist.age'), __('eccd_checklist.status'), __('eccd_checklist.standard'), __('eccd_checklist.interpretation')]">
                <x-slot:empty><x-ui.empty-state :message="__('eccd_checklist.no_evaluations')" /></x-slot:empty>
                @foreach($evaluations as $evaluation)
                    <tr>
                        <x-ui.table-cell :label="__('eccd_checklist.instrument')">{{ $evaluation->instrument->label() }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('eccd_terms.assessment_term')">
                            {{ $evaluation->term?->label() ?? __('eccd_terms.legacy') }}
                            @if($evaluation->is_term_recheck)
                                <x-ui.badge variant="info">{{ __('eccd_terms.recheck') }}</x-ui.badge>
                            @endif
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="__('eccd_checklist.evaluation')">
                            @can('results', $evaluation)
                                <a class="kl-focus font-semibold underline" href="{{ route('eccd.evaluations.results', $evaluation) }}">{{ $evaluation->bookletSequence() }}</a>
                            @elsecan('update', $evaluation)
                                <a class="kl-focus font-semibold underline" href="{{ route('eccd.evaluations.checklist', $evaluation) }}">{{ $evaluation->bookletSequence() }}</a>
                            @else
                                {{ $evaluation->bookletSequence() }}
                            @endcan
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="__('eccd_checklist.date')">{{ $evaluation->tested_on->toDateString() }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('eccd_checklist.age')">{{ __('eccd_checklist.age_value', ['years' => $evaluation->age_years, 'months' => $evaluation->age_months, 'days' => $evaluation->age_days]) }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('eccd_checklist.status')"><x-ui.badge :variant="$evaluation->finalized_at ? 'success' : 'info'">{{ $evaluation->status->label() }}</x-ui.badge></x-ui.table-cell>
                        <x-ui.table-cell :label="__('eccd_checklist.standard')">
                            @if($evaluation->finalized_at)
                                {{ $evaluation->standard_score ?? __('eccd_checklist.no_official_score') }}
                            @endif
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="__('eccd_checklist.interpretation')">
                            @if($evaluation->interpretation)
                                <x-records.label :token="\App\Support\RecordColors::token('band', $evaluation->interpretation->range_label)">
                                    {{ __('eccd_checklist.source_text', ['text' => $evaluation->interpretation->label]) }}
                                </x-records.label>
                            @endif
                        </x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
        </div>
        <x-school-year.pagination :paginator="$evaluations" />
    </x-ui.card>
    @include('eccd.partials.child-progress')
    <section class="space-y-3">
        <x-ui.page-header :title="__('expert.title')">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route(auth()->user()->role === 'teacher' ? 'teacher.recommendations.index' : 'admin.recommendations.index', ['student' => $student->id])">{{ __('expert.full_list') }}</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
        @include('expert.feedback')
        @forelse($recommendations as $row)
            @include('expert.recommendation', ['row' => $row, 'reviewable' => auth()->user()->role === 'teacher'])
        @empty
            <x-ui.empty-state :message="__('expert.empty')" />
        @endforelse
        <x-school-year.pagination :paginator="$recommendations" />
    </section>
    @include('eccd.partials.legacy')
</div>
@endsection
