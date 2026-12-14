@extends('layouts.admin')

@section('title', __('expert.rule_base'))
@section('page-title', __('expert.rule_base'))
@section('page-subtitle', __('admin_revision.rules_sub'))

@push('styles')
<style>
    @media print {
        #app-sidebar, header, .expert-print-controls { display: none !important; }
        main { margin: 0 !important; padding: 0 !important; }
    }
</style>
@endpush

@section('content')
    @php($columns = [__('expert.rule_base'), __('expert.if'), __('expert.then'), __('attendance.status'), __('school_year.actions')])
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 expert-print-controls" data-no-print>
            <x-ui.badge variant="violet">{{ trans_choice('admin_revision.active_rules', $activeRuleCount) }}</x-ui.badge>
            <x-ui.button class="print:hidden" onclick="window.print()" variant="secondary">{{ __('expert.print') }}</x-ui.button>
        </div>
        @include('expert.feedback')
        <x-ui.card :title="__('expert.rule_base')">
            <x-ui.table :columns="$columns" :caption="__('expert.rule_base')" :is-empty="$rules->isEmpty()">
                <x-slot:empty><x-ui.empty-state :message="__('design.not_available')" /></x-slot:empty>
                @foreach($rules as $rule)
                    <tr role="row" class="break-inside-avoid">
                        <x-ui.table-cell :label="$columns[0]">
                            <p class="font-mono">{{ $rule->code }}</p>
                            <p class="font-semibold">{{ \App\Modules\Expert\Services\RuleText::localized($rule->name) }}</p>
                            <p class="mt-1 text-kl-ink-muted">{{ $rule->source['citation'] }}</p>
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="$columns[1]">
                            <ul class="list-disc space-y-1 pl-4">
                                @foreach($rule->conditions['all'] as $condition)
                                    <li>{{ \App\Modules\Expert\Services\RuleText::condition($condition) }}</li>
                                @endforeach
                            </ul>
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="$columns[2]">
                            @if($rule->recommendation !== [])
                                <p>{{ \App\Modules\Expert\Services\RuleText::template($rule->recommendation) }}</p>
                            @endif
                            @foreach($rule->actions['assert'] as $assertion)
                                <p>{{ __('expert.asserts', ['fact' => \App\Modules\Expert\Services\RuleText::condition($assertion + ['op' => '='])]) }}</p>
                            @endforeach
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="$columns[3]">
                            <div class="flex flex-wrap gap-1">
                                <x-ui.badge :variant="$rule->active ? 'success' : 'neutral'">{{ __($rule->active ? 'expert.active' : 'expert.inactive') }}</x-ui.badge>
                                <x-ui.badge :variant="$rule->status->value === 'draft' ? 'warning' : 'info'">{{ __('expert.rule_status.'.$rule->status->value) }}</x-ui.badge>
                                <x-ui.badge>{{ __('expert.severity.'.$rule->severity->value) }}</x-ui.badge>
                                <x-ui.badge class="font-mono">{{ __('expert.version', ['version' => $rule->version]) }}</x-ui.badge>
                            </div>
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="$columns[4]" class="print:hidden">
                            <form class="print:hidden" method="POST" action="{{ route('admin.expert.toggle', $rule) }}" data-no-print>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="active" value="{{ $rule->active ? 0 : 1 }}">
                                <x-ui.button type="submit" size="sm" variant="secondary">{{ __($rule->active ? 'expert.deactivate' : 'expert.activate') }}</x-ui.button>
                            </form>
                        </x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    </div>
@endsection
