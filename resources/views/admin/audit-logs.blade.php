@extends('layouts.admin')

@section('title', __('audit.title'))
@section('page-title', __('audit.title'))
@section('inline-feedback', '1')

@section('content')
@php
    $columns = [__('audit.created_at'), __('audit.action'), __('audit.actor'), __('audit.subject_id'), __('audit.details')];
@endphp
<div class="mx-auto max-w-6xl space-y-4">
    <x-school-year.feedback />
    <x-ui.card>
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid gap-4 sm:grid-cols-2">
            <x-ui.field as="select" name="action" :label="__('audit.action')">
                <option value="">{{ __('audit.all_actions') }}</option>
                @foreach(\App\Modules\Audit\Enums\AuditAction::cases() as $action)
                    <option value="{{ $action->value }}" @selected(($filters['action'] ?? null) === $action->value)>{{ __('audit.actions.'.$action->value) }}</option>
                @endforeach
            </x-ui.field>
            <x-ui.field name="user_id" type="number" min="1" :label="__('audit.user_id')" :value="$filters['user_id'] ?? null" :help="__('audit.user_id_help')" />
            <div class="flex flex-wrap gap-2 sm:col-span-2">
                <x-ui.button type="submit">{{ __('audit.filter') }}</x-ui.button>
                @if(array_filter($filters))
                    <x-ui.button variant="secondary" :href="route('admin.audit-logs.index')">{{ __('audit.clear') }}</x-ui.button>
                @endif
            </div>
        </form>
    </x-ui.card>

    <x-ui.card>
        <x-ui.table :columns="$columns" :caption="__('audit.title')" :is-empty="$logs->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('audit.empty')" icon="checkmark-circle" /></x-slot:empty>
            @foreach($logs as $log)
                <tr role="row">
                    <x-ui.table-cell :label="$columns[0]">
                        <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('Y-m-d H:i') }}</time>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[1]">{{ __('audit.actions.'.$log->action->value) }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[2]">
                        @if($log->actor)
                            <a class="kl-focus text-kl-info underline" href="{{ route('admin.audit-logs.index', array_replace($filters, ['user_id' => $log->user_id])) }}">{{ $log->actor->full_name }}</a>
                        @else
                            {{ __('audit.unknown_user') }}
                        @endif
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[3]">{{ $log->subject_id }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[4]" class="kl-table-detail">
                        <details>
                            <summary class="kl-focus cursor-pointer font-semibold text-kl-info">{{ __('audit.details') }}</summary>
                            <div class="mt-3 space-y-3">
                                @foreach(['before' => $log->before, 'after' => $log->after] as $side => $snapshot)
                                    <div>
                                        <p class="font-semibold">{{ __('audit.'.$side) }}</p>
                                        @if($snapshot === null)
                                            <p class="text-kl-ink-muted">{{ __('audit.no_snapshot') }}</p>
                                        @else
                                            <pre class="max-w-sm whitespace-pre-wrap break-all rounded-lg bg-kl-surface-muted p-2 text-xs">{{ json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @endif
                                    </div>
                                @endforeach
                                <dl class="text-xs">
                                    <dt class="font-semibold">{{ __('audit.ip') }}</dt>
                                    <dd>{{ $log->ip ?? __('design.not_available') }}</dd>
                                    <dt class="mt-1 font-semibold">{{ __('audit.user_agent') }}</dt>
                                    <dd class="max-w-sm break-all">{{ $log->user_agent ?? __('design.not_available') }}</dd>
                                </dl>
                            </div>
                        </details>
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$logs" />
    </x-ui.card>
</div>
@endsection
