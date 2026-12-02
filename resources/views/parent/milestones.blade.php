@extends('layouts.parent')

@section('title', __('parent_ui.milestones_title'))
@section('page-title', __('parent_ui.milestones_title'))

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    @if($child)
        <x-ui.card class="space-y-4">
            @include('eccd.partials.child-heading', ['student' => $child, 'subtitle' => __('parent_ui.milestones_title')])
            @if($children->total() > 1)
                <details @if($children->currentPage() > 1) open @endif>
                    <summary class="kl-focus cursor-pointer rounded-lg text-sm font-semibold">{{ __('eccd_checklist.child_choices') }}</summary>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach($children as $choice)
                            <x-ui.button size="sm" :variant="$choice->is($child) ? 'primary' : 'secondary'"
                                :href="route('parent.milestones.index', ['child_id' => $choice->id])">{{ $choice->name }}</x-ui.button>
                        @endforeach
                    </div>
                    <x-school-year.pagination :paginator="$children" />
                </details>
            @endif
        </x-ui.card>
        @forelse($evaluations as $evaluation)
            <x-ui.card id="evaluation-{{ $evaluation->id }}" class="space-y-4">
                <x-ui.page-header :title="$evaluation->instrument->label().' · '.__('eccd_checklist.evaluation_number', ['number' => $evaluation->sequence])" />
                <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <div><dt class="text-kl-ink-muted">{{ __('eccd_checklist.date') }}</dt><dd class="font-semibold">{{ $evaluation->tested_on->toDateString() }}</dd></div>
                    <div><dt class="text-kl-ink-muted">{{ __('eccd_checklist.examiner') }}</dt><dd class="font-semibold">{{ $evaluation->examiner_name }}</dd></div>
                </dl>
                <p class="rounded-xl bg-kl-surface-muted p-3 font-semibold">
                    {{ $evaluation->interpretation ? __('eccd_checklist.source_text', ['text' => $evaluation->interpretation->label]) : __('eccd_checklist.no_interpretation') }}
                </p>
                <x-ui.table :caption="__('eccd_checklist.level')" :columns="[__('eccd_checklist.domain'), __('eccd_checklist.level')]">
                    @foreach($levels[$evaluation->id] ?? [] as $level)
                        <tr>
                            <th scope="row" class="font-semibold">{{ __('eccd.domain_'.$level['domain']->key) }}</th>
                            <x-ui.table-cell :label="__('eccd_checklist.level')">
                                {{ $level['band'] ? __('eccd_checklist.levels.'.$level['band']->min_score) : __('eccd_checklist.unknown') }}
                            </x-ui.table-cell>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state :message="__('eccd_checklist.no_finalized')" /></x-ui.card>
        @endforelse
        @include('eccd.partials.legacy', ['showLegacyNotes' => false])
    @else
        <x-ui.card><x-ui.empty-state :message="__('parent_ui.no_child_selected')" /></x-ui.card>
    @endif
</div>
@endsection
