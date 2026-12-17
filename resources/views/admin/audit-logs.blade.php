@extends('layouts.admin')

@section('title', __('audit.title'))
@section('page-title', __('audit.title'))
@section('page-subtitle', __('admin_revision.audit_sub'))
@section('inline-feedback', '1')

@section('content')
@php
    $columns = [__('audit.actor'), __('audit.action'), __('audit.created_at'), __('audit.details')];
    $moduleIcons = config('kidlink.audit.module_icons');
    $chips = [];
    foreach ($moduleCounts as $module => $count) {
        $chips[] = [
            'label' => __($module === 'all' ? 'admin_revision.audit_all' : 'admin_revision.module_'.$module),
            'count' => $count,
            'href' => route('admin.audit-logs.index', array_filter(['user_id' => $filters['user_id'] ?? null, 'module' => $module === 'all' ? null : $module])),
            'active' => ($filters['module'] ?? 'all') === $module,
        ];
    }
@endphp
<div class="space-y-6">
    <x-school-year.feedback />
    <x-ui.chips :items="$chips" :label="__('admin_revision.audit_module')" />
    <x-ui.card>
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid gap-4 sm:grid-cols-2">
            @if(isset($filters['module']))
                <input type="hidden" name="module" value="{{ $filters['module'] }}">
            @endif
            <x-ui.field as="select" name="action" :label="__('audit.action')">
                <option value="">{{ __('audit.all_actions') }}</option>
                @foreach(\App\Modules\Audit\Enums\AuditAction::cases() as $action)
                    @continue(isset($filters['module']) && $filters['module'] !== $action->module())
                    <option value="{{ $action->value }}" @selected(($filters['action'] ?? null) === $action->value)>{{ __('audit.actions.'.$action->value) }}</option>
                @endforeach
            </x-ui.field>
            <x-ui.field name="user_id" type="number" min="1" :label="__('audit.user_id')" :value="$filters['user_id'] ?? null" :help="__('audit.user_id_help')" />
            <x-ui.filter-actions class="sm:col-span-2" :reset="route('admin.audit-logs.index')" />
        </form>
    </x-ui.card>

    <x-ui.card :title="__('admin_revision.activity_stream')">
        <x-ui.table :columns="$columns" :caption="__('audit.title')" :is-empty="$logs->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('audit.empty')" icon="checkmark-circle" /></x-slot:empty>
            @foreach($logs as $log)
                @php($module = $log->action->module())
                <tr role="row">
                    <x-ui.table-cell :label="$columns[0]">
                        @if($log->actor)
                            <a class="kl-focus font-semibold text-kl-ink underline decoration-kl-border underline-offset-4 hover:text-kl-primary" href="{{ route('admin.audit-logs.index', array_replace($filters, ['user_id' => $log->user_id])) }}">{{ $log->actor->full_name }}</a>
                        @else
                            <span class="font-semibold">{{ __('audit.unknown_user') }}</span>
                        @endif
                        <p class="mt-0.5 font-mono text-xs text-kl-ink-muted">{{ __('audit.user_id') }} {{ $log->user_id ?? __('design.not_available') }}</p>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[1]">
                        <p class="font-semibold">{{ __('audit.actions.'.$log->action->value) }}</p>
                        <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-kl-ink-muted">
                            <x-ui.badge variant="info" data-audit-module="{{ $module }}"><x-icon :name="$moduleIcons[$module] ?? config('kidlink.audit.default_module_icon')" class="size-4" />{{ __('admin_revision.module_'.$module) }}</x-ui.badge>
                            @if($log->subject_id !== null)
                                <span class="font-mono">{{ __('audit.record', ['id' => $log->subject_id]) }}</span>
                            @endif
                        </p>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[2]" mono>
                        <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('Y-m-d H:i') }}</time>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[3]" class="text-right">
                        <div x-data>
                            <x-ui.button size="sm" variant="secondary" class="whitespace-nowrap" aria-haspopup="dialog" aria-controls="audit-change-{{ $log->id }}"
                                x-ref="changeTrigger" @click="$refs.changeCard.showModal()">
                                <x-icon name="document-text" class="size-4" />{{ __('audit.view_changes') }}
                            </x-ui.button>
                            <dialog id="audit-change-{{ $log->id }}" x-ref="changeCard" @close="$refs.changeTrigger.focus()" @click.self="$el.close()"
                                aria-labelledby="audit-change-{{ $log->id }}-title" data-audit-change-card
                                class="kl-dialog m-auto w-[calc(100%-2rem)] max-w-2xl rounded-3xl border border-kl-border-soft bg-kl-surface p-5 text-left text-kl-ink shadow-xl sm:p-7">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <h2 id="audit-change-{{ $log->id }}-title" class="text-lg font-bold">{{ __('audit.details') }}</h2>
                                        <p class="mt-1 text-sm text-kl-ink-muted">{{ __('audit.actions.'.$log->action->value) }} &middot; <span class="font-mono">{{ $log->created_at->format('Y-m-d H:i') }}</span></p>
                                    </div>
                                    <x-ui.button size="sm" variant="ghost" :aria-label="__('audit.close')" @click="$refs.changeCard.close()"><x-icon name="close-circle" class="size-5" /></x-ui.button>
                                </div>
                                @php($rows = $log->changeRows())
                                @if($rows === [])
                                    <p class="mt-4 text-sm text-kl-ink-muted">{{ __('audit.no_changes') }}</p>
                                @else
                                    <div class="mt-4 overflow-x-auto rounded-2xl border border-kl-border-soft">
                                        <table class="w-full text-sm">
                                            <thead class="bg-kl-table-head text-left text-kl-ink-muted">
                                                <tr><th scope="col" class="px-3 py-2">{{ __('audit.field') }}</th><th scope="col" class="px-3 py-2">{{ __('audit.before') }}</th><th scope="col" class="px-3 py-2">{{ __('audit.after') }}</th></tr>
                                            </thead>
                                            <tbody class="divide-y divide-kl-border-soft">
                                                @foreach($rows as $row)
                                                    <tr @class(['bg-kl-warning-container/40' => $row['changed']])>
                                                        <th scope="row" class="px-3 py-2 text-left font-bold">{{ $row['field'] }}</th>
                                                        <td class="break-all px-3 py-2 font-mono text-xs">{{ $row['before'] ?? __('audit.no_snapshot') }}</td>
                                                        <td class="break-all px-3 py-2 font-mono text-xs">{{ $row['after'] ?? __('audit.no_snapshot') }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                                <dl class="mt-4 divide-y divide-kl-border-soft text-xs">
                                    <div class="flex gap-3 py-2"><dt class="w-28 shrink-0 font-bold">{{ __('audit.ip') }}</dt><dd class="font-mono">{{ $log->ip ?? __('design.not_available') }}</dd></div>
                                    <div class="flex gap-3 py-2"><dt class="w-28 shrink-0 font-bold">{{ __('audit.user_agent') }}</dt><dd class="break-all">{{ $log->user_agent ?? __('design.not_available') }}</dd></div>
                                </dl>
                            </dialog>
                        </div>
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$logs" />
    </x-ui.card>
</div>
@endsection
