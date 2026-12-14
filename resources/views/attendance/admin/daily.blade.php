@extends('layouts.admin')

@section('title', __('attendance.daily_report'))
@section('page-title', __('attendance.reports_title'))
@section('page-subtitle', __('attendance.daily_report'))

@include('attendance.admin.print')

@section('content')
@php
    $reportRoute = 'admin.attendance.reports.daily';
    $reportFilters = ['section' => $selection, 'date' => $date->toDateString()];
@endphp
<div class="attendance-report mx-auto max-w-6xl space-y-5">
    @include('attendance.admin.report-navigation')
    @unless($print)
        <x-ui.card data-no-print class="space-y-4">
            <x-attendance.section-picker :sections="$sections" :current="$section" :target="$reportRoute"
                :filters="['date' => $reportFilters['date']]" :show-year="true" :show-unplaced="true" />
            <form method="GET" action="{{ route($reportRoute) }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="section" value="{{ $selection }}">
                <x-ui.field type="date" name="date" :label="__('attendance.date')" :value="$date->toDateString()" />
                <x-ui.button type="submit" variant="secondary">{{ __('attendance.filter') }}</x-ui.button>
                @if($rows->isNotEmpty())
                    <x-ui.button :href="route($reportRoute, $reportFilters + ['print' => 1])" target="_blank" rel="noopener">
                        {{ __('attendance.print') }}
                    </x-ui.button>
                @endif
            </form>
        </x-ui.card>
    @endunless
        <x-ui.card data-report-card class="space-y-5">
            @include('attendance.admin.report-heading', ['heading' => __('attendance.daily_report'), 'period' => $date->translatedFormat('l, F j, Y')])
            @if($sheet?->submitted_at)
                <p class="text-center text-sm text-kl-ink-muted">{{ __('attendance.submitted_at', ['date' => $sheet->submitted_at->translatedFormat('M j, Y H:i')]) }}</p>
            @endif
            <x-ui.table :columns="[__('attendance.child'), __('attendance.status'), __('attendance.arrival_time'), __('attendance.reason')]" :caption="__('attendance.daily_report')" :is-empty="$rows->isEmpty()">
                <x-slot:empty><x-ui.empty-state :message="__('attendance.empty_report')" /></x-slot:empty>
                @foreach($rows as $record)
                    <tr role="row">
                        <x-ui.table-cell :label="__('attendance.child')">{{ $record->student->name }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('attendance.status')">
                            <x-attendance.mark :status="$record->recordedStatus()" />
                            @if($record->corrected_at)
                                <x-ui.badge variant="info">{{ __('attendance.corrected') }}</x-ui.badge>
                            @endif
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="__('attendance.arrival_time')">{{ $record->arrival_time ? substr($record->arrival_time, 0, 5) : '' }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('attendance.reason')" class="break-words">{{ $record->reason }}
                            @if($record->proof_path)
                                <x-attendance.proof :url="route('attendance.proof.record', $record)" />
                            @endif
                        </x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
            @if($rows->isNotEmpty())
                @include('attendance.admin.report-signatures', ['worker' => $sheet?->submitter ?? $section?->teacher])
            @endif
            @if(!$print && $rows->hasPages())
                <p class="hidden text-center text-sm print:block">{{ __('school_year.pagination.position', ['page' => $rows->currentPage(), 'last' => $rows->lastPage()]) }}</p>
            @endif
        </x-ui.card>
    @unless($print)
        <div data-no-print><x-school-year.pagination :paginator="$rows" /></div>
    @endunless
</div>
@endsection
