@extends('layouts.parent')

@section('title', __('parent_ui.milestones_title'))
@section('page-title', __('parent_ui.milestones_title'))
@if($child)
    @section('page-subtitle', $child->name)
@endif

@section('content')
<div class="space-y-6">
    @if($child)
        <x-parent.child-switcher :children="$children" :child="$child" />
        <x-parent.banner :title="__('parent_ui.developmental_milestones')" variant="violet">
            <x-slot:avatar><x-ui.badge variant="violet" class="size-12 shrink-0 justify-center !bg-kl-brand-purple !text-kl-on-primary"><x-icon name="trophy" class="size-5" /></x-ui.badge></x-slot:avatar>
            @if($assessment)
                <x-slot:status>
                    @if($assessment['band'])
                        <x-records.label :token="\App\Support\RecordColors::token('band', $assessment['band']->range_label)">{{ $assessment['band']->label }}</x-records.label>
                    @endif
                </x-slot:status>
                {{ $assessment['evaluation']->term?->label() ?? $assessment['evaluation']->instrument->label() }} ·
                <time datetime="{{ $assessment['evaluation']->tested_on->toDateString() }}">{{ $assessment['evaluation']->tested_on->translatedFormat('M j, Y') }}</time>
            @else
                {{ __('parent_ui.not_assessed') }}
            @endif
        </x-parent.banner>
        @if($assessment)
            <div class="grid items-start gap-6 xl:grid-cols-2">
                @foreach($assessment['domains'] as $domain)
                    <x-ui.card :title="$domain['name']">
                        <x-slot:actions>
                            @if($domain['band'])
                                <x-records.label :token="\App\Support\RecordColors::token('band', $domain['range'])">{{ $domain['band'] }}</x-records.label>
                            @else
                                <x-ui.badge>{{ __('eccd_checklist.no_official_score') }}</x-ui.badge>
                            @endif
                        </x-slot:actions>
                        <ul class="space-y-2">
                            @foreach($domain['items'] as $item)
                                <li class="flex items-start gap-3 text-sm" data-milestone-achieved="{{ $item['achieved'] ? 'true' : 'false' }}">
                                    <span @class(['grid size-5 shrink-0 place-items-center rounded-full border', 'border-kl-brand-green bg-kl-brand-green text-kl-on-success-container' => $item['achieved'], 'border-kl-ink-muted' => !$item['achieved']]) aria-hidden="true">
                                        @if($item['achieved'])
                                            <x-icon name="checkmark" class="size-3" />
                                        @endif
                                    </span>
                                    <span class="sr-only">{{ $item['mark']?->label() ?? __('eccd_checklist.not_administered') }}</span>
                                    <span>{{ __('eccd_checklist.source_text', ['text' => $item['text']]) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
        @include('eccd.partials.child-progress')
        @include('eccd.partials.legacy', ['showLegacyNotes' => false])
    @else
        <x-ui.card><x-ui.empty-state :message="__('parent_ui.no_child_selected')" /></x-ui.card>
    @endif
</div>
@endsection
