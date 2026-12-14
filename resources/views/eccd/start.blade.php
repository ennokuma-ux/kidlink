@extends('layouts.teacher')

@section('title', __('eccd_checklist.start'))
@section('page-title', __('eccd_checklist.title'))
@section('page-subtitle', $student->name)

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    @include('eccd.partials.child-heading', ['subtitle' => __('eccd_checklist.start')])
    <x-profiling.child-nav :student="$student" />
    @include('eccd.partials.feedback')

    <x-ui.card class="space-y-4">
        <form method="GET" action="{{ route('children.eccd.create', $student) }}" class="flex flex-wrap items-end gap-3">
            <x-ui.field type="date" name="tested_on" :label="__('eccd_checklist.date')" :value="$date->toDateString()"
                :min="$year?->starts_on" :max="min($year?->ends_on ?? today()->toDateString(), today()->toDateString())" required />
            <x-ui.field as="select" name="term_id" :label="__('eccd_terms.assessment_term')">
                <option value="">{{ __('eccd_terms.by_date') }}</option>
                @foreach($terms as $term)
                    <option value="{{ $term->id }}" @selected((int) $termId === $term->id)>{{ $term->label() }}</option>
                @endforeach
            </x-ui.field>
            <x-ui.button type="submit" variant="secondary">{{ __('eccd_checklist.review_date') }}</x-ui.button>
        </form>
        @if($planError)
            <x-ui.alert variant="warning">{{ $planError }}</x-ui.alert>
        @endif
        @if($plan)
            <dl class="grid gap-3 rounded-xl bg-kl-surface-muted p-4 sm:grid-cols-2">
                <div><dt class="text-sm text-kl-ink-muted">{{ __('eccd_terms.assessment_term') }}</dt><dd class="font-semibold">{{ $plan['term']->label() }}</dd></div>
                <div><dt class="text-sm text-kl-ink-muted">{{ __('eccd_checklist.instrument') }}</dt><dd class="font-semibold">{{ $plan['booklet']->code->label() }}</dd></div>
                <div><dt class="text-sm text-kl-ink-muted">{{ __('eccd_checklist.age') }}</dt><dd class="font-semibold">{{ __('eccd_checklist.age_value', ['years' => $plan['age']->years, 'months' => $plan['age']->months, 'days' => $plan['age']->days]) }}</dd></div>
                <div>
                    <dt class="text-sm text-kl-ink-muted">{{ __('eccd_checklist.evaluation') }}</dt>
                    <dd class="font-semibold">
                        {{ $plan['sequence'] }}
                        @if($plan['window'])
                            ({{ __('eccd_checklist.age_window', ['min' => $plan['window']->minMonths, 'max' => $plan['window']->maxMonths]) }})
                        @endif
                        @if($plan['recheck'])
                            <x-ui.badge variant="info">{{ __('eccd_terms.recheck') }}</x-ui.badge>
                        @endif
                    </dd>
                </div>
            </dl>
        @endif
    </x-ui.card>

    @if($plan)
        <x-ui.card>
            <form method="POST" action="{{ route('children.eccd.store', $student) }}" class="space-y-6">
                @csrf
                <input type="hidden" name="tested_on" value="{{ $date->toDateString() }}">
                <input type="hidden" name="term_id" value="{{ $plan['term']->id }}">
                @include('eccd.partials.details-fields', ['evaluation' => null, 'canChooseStart' => $plan['canStartAtOptional']])
                <x-ui.button type="submit">{{ __('eccd_checklist.new_draft') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</div>
@endsection
