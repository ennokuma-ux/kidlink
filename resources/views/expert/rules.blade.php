@extends('layouts.admin')

@section('title', __('expert.rule_base'))
@section('page-title', __('expert.rule_base'))

@push('styles')
<style>
    @media print {
        #app-sidebar, header, .expert-print-controls { display: none !important; }
        main { margin: 0 !important; padding: 0 !important; }
    }
</style>
@endpush

@section('content')
    <div class="space-y-5">
        <x-ui.page-header :title="__('expert.rule_base')">
            <x-slot:actions>
                <x-ui.button class="expert-print-controls print:hidden" onclick="window.print()" variant="secondary">{{ __('expert.print') }}</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
        @include('expert.feedback')
        @foreach($rules as $rule)
            <x-ui.card class="break-inside-avoid">
                <div class="space-y-2">
                    <h2 class="text-lg font-semibold">{{ $rule->code }} · {{ \App\Modules\Expert\Services\RuleText::localized($rule->name) }}</h2>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.badge :variant="$rule->status->value === 'draft' ? 'warning' : 'info'">{{ __('expert.rule_status.'.$rule->status->value) }}</x-ui.badge>
                        <x-ui.badge>{{ __('expert.severity.'.$rule->severity->value) }}</x-ui.badge>
                        <x-ui.badge>{{ __('expert.version', ['version' => $rule->version]) }}</x-ui.badge>
                        <x-ui.badge>{{ __($rule->active ? 'expert.active' : 'expert.inactive') }}</x-ui.badge>
                    </div>
                    <p class="text-sm text-kl-ink-muted">{{ $rule->source['citation'] }}</p>
                    <h3 class="font-semibold">{{ __('expert.if') }}</h3>
                    <ul class="list-disc pl-5">
                        @foreach($rule->conditions['all'] as $condition)
                            <li>{{ \App\Modules\Expert\Services\RuleText::condition($condition) }}</li>
                        @endforeach
                    </ul>
                    <h3 class="font-semibold">{{ __('expert.then') }}</h3>
                    @if($rule->recommendation !== [])
                        <p>{{ \App\Modules\Expert\Services\RuleText::template($rule->recommendation) }}</p>
                    @endif
                    @foreach($rule->actions['assert'] as $assertion)
                        <p>{{ __('expert.asserts', ['fact' => \App\Modules\Expert\Services\RuleText::condition($assertion + ['op' => '='])]) }}</p>
                    @endforeach
                    <form class="print:hidden" method="POST" action="{{ route('admin.expert.toggle', $rule) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="active" value="{{ $rule->active ? 0 : 1 }}">
                        <x-ui.button type="submit" size="sm" variant="secondary">{{ __($rule->active ? 'expert.deactivate' : 'expert.activate') }}</x-ui.button>
                    </form>
                </div>
            </x-ui.card>
        @endforeach
    </div>
@endsection
