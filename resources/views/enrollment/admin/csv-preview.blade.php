@extends('profiling.layout')

@php $heading = __($batch->confirmed_at ? 'enrollment.csv.summary' : 'enrollment.csv.preview'); @endphp
@section('title', $heading)
@section('page-title', $heading)

@section('content')
<div class="space-y-4">
    <x-school-year.feedback />
    <x-ui.page-header :title="$heading">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('admin.enrollment-imports.create')">{{ __('enrollment.csv.title') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <x-ui.card class="space-y-4">
        <div class="flex flex-wrap gap-2">
            @foreach(\App\Modules\Enrollment\Enums\ImportRowStatus::cases() as $rowStatus)
                <x-ui.badge :variant="match($rowStatus->value) { 'imported' => 'success', 'invalid', 'failed' => 'danger', default => 'info' }">
                    {{ __('enrollment.csv.'.$rowStatus->value.'_count', ['count' => (int) ($counts[$rowStatus->value] ?? 0)]) }}
                </x-ui.badge>
            @endforeach
        </div>

        @if($batch->confirmed_at)
            <p class="text-sm text-kl-ink-muted">{{ __('enrollment.csv.confirmed_at', ['date' => $batch->confirmed_at->toDateString()]) }}</p>
        @elseif(($counts['ready'] ?? 0) > 0)
            <x-ui.confirm :action="route('admin.enrollment-imports.confirm', $batch)" :title="__('enrollment.csv.confirm')"
                :trigger="__('enrollment.csv.confirm')" :verb="__('enrollment.csv.confirm')" :consequence="__('enrollment.csv.confirm_help')" />
        @endif

        <x-ui.table :columns="[__('enrollment.csv.row'), __('enrollment.csv.child'), __('enrollment.csv.result'), __('enrollment.csv.errors_heading')]"
            :caption="$heading" :is-empty="$rows->isEmpty()">
            @foreach($rows as $row)
                <tr>
                    <x-ui.table-cell :label="__('enrollment.csv.row')">{{ $row->number }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('enrollment.csv.child')">{{ $row->label }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('enrollment.csv.result')">{{ $row->status->label() }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('enrollment.csv.errors_heading')">
                        @if($row->errors)
                            <ul class="list-disc pl-4 text-sm text-kl-danger">
                                @foreach($row->errors as $error) <li>{{ $error }}</li> @endforeach
                            </ul>
                        @endif
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$rows" />
    </x-ui.card>
</div>
@endsection
