@extends('layouts.teacher')

@section('title', __('attendance.submitted_title'))
@section('page-title', __('attendance.title'))
@section('inline-feedback', '1')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <x-ui.page-header :title="__('attendance.submitted_title')" :subtitle="$sheet->section->display_name.' | '.$sheet->date->translatedFormat('l, F j, Y')">
        <x-slot:actions>
            <x-ui.badge variant="success">{{ $sheet->status->label() }}</x-ui.badge>
            <x-ui.button variant="secondary" :href="route('teacher.attendance.history', ['month' => $sheet->date->format('Y-m')])">{{ __('attendance.history_title') }}</x-ui.button>
            <x-ui.button variant="secondary" :href="route('teacher.attendance.index')">{{ __('attendance.back_to_day') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    @include('attendance.partials.feedback')
    @if($sheet->submitted_at)
        <p class="text-sm text-kl-ink-muted">{{ __('attendance.submitted_at', ['date' => $sheet->submitted_at->translatedFormat('M j, Y H:i')]) }}</p>
    @endif

    @include('attendance.partials.status-counts')

    <x-ui.card :title="__('cdw.check_in')">
        <form method="GET" action="{{ route('teacher.attendance.sheets.show', $sheet) }}" class="mb-4 flex flex-wrap items-end gap-3">
            <x-records.filters :section-field="false" />
            <x-ui.button type="submit" variant="secondary">{{ __('audit.filter') }}</x-ui.button>
        </form>
        <x-ui.table :columns="[__('attendance.child'), __('attendance.status'), __('attendance.arrival_time'), __('attendance.reason'), __('attendance.actions')]"
            :caption="__('attendance.submitted_title')" :is-empty="$records->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('attendance.empty_report')" /></x-slot:empty>
            @foreach($records as $record)
                <tr>
                    <x-ui.table-cell :label="__('attendance.child')">
                        <div class="flex items-center gap-2 font-semibold">
                            <x-ui.avatar :student="$record->student" alt="" />
                            {{ $record->student->name }}
                        </div>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('attendance.status')">
                        <x-attendance.mark :status="$record->recordedStatus()" />
                        @if($record->corrected_at)
                            <x-ui.badge variant="info">{{ __('attendance.corrected') }}</x-ui.badge>
                        @endif
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('attendance.arrival_time')" mono>{{ $record->arrival_time ? substr($record->arrival_time, 0, 5) : '' }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('attendance.reason')" class="break-words">{{ $record->reason }}
                        @if($record->proof_path)
                            <x-attendance.proof :url="route('attendance.proof.record', $record)" />
                        @endif
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('attendance.actions')">
                        @if($record->latestCorrection)
                            <x-ui.badge>{{ $record->latestCorrection->status->label() }}</x-ui.badge>
                        @endif
                        <x-ui.button class="mt-1" size="sm" variant="secondary" :href="route('teacher.attendance.corrections.show', $record)">
                            {{ $record->latestCorrection?->status === \App\Modules\Attendance\Enums\CorrectionStatus::Pending
                                ? __('attendance.correction_history') : __('attendance.request_correction') }}
                        </x-ui.button>
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$records" />
    </x-ui.card>
</div>
@endsection
