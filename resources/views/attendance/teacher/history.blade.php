@extends('layouts.teacher')

@section('title', __('attendance.history_title'))
@section('page-title', __('attendance.title'))

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <x-ui.page-header :title="__('attendance.history_title')" :subtitle="$month->translatedFormat('F Y')">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('teacher.attendance.index')">{{ __('attendance.back_to_day') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="space-y-4">
        <form method="GET" action="{{ route('teacher.attendance.history') }}" class="flex flex-wrap items-end gap-3">
            <x-ui.field type="month" name="month" :label="__('attendance.month')" :value="$month->format('Y-m')" />
            <x-records.filters :sections="$sections" historical />
            <x-ui.button type="submit" variant="secondary">{{ __('attendance.filter') }}</x-ui.button>
        </form>
        <x-ui.table :columns="[__('attendance.date'), __('attendance.section'), __('attendance.status'), __('attendance.corrections_title'), __('attendance.actions')]"
            :caption="__('attendance.history_title')" :is-empty="$sheets->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('attendance.empty_history')" /></x-slot:empty>
            @foreach($sheets as $sheet)
                <tr>
                    <x-ui.table-cell :label="__('attendance.date')">{{ $sheet->date->translatedFormat('M j, Y') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('attendance.section')"><x-records.label :token="$sheet->section->color_token">{{ $sheet->section->display_name }}</x-records.label></x-ui.table-cell>
                    <x-ui.table-cell :label="__('attendance.status')">
                        <x-ui.badge>{{ $sheet->status->label() }}</x-ui.badge>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('attendance.corrections_title')">
                        @if($sheet->pending_count)
                            <x-ui.badge variant="warning">{{ __('attendance.corrections.pending') }} ({{ $sheet->pending_count }})</x-ui.badge>
                        @endif
                        @if($sheet->corrected_count)
                            <x-ui.badge variant="info">{{ __('attendance.corrected') }} ({{ $sheet->corrected_count }})</x-ui.badge>
                        @endif
                        @if($sheet->rejected_count)
                            <x-ui.badge>{{ __('attendance.corrections.rejected') }} ({{ $sheet->rejected_count }})</x-ui.badge>
                        @endif
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('attendance.actions')">
                        @if($sheet->status === \App\Modules\Attendance\Enums\SheetStatus::Submitted)
                            <x-ui.button variant="secondary" size="sm" :href="route('teacher.attendance.sheets.show', ['sheet' => $sheet, 'age_group' => request('age_group')])">{{ __('attendance.open_sheet') }}</x-ui.button>
                        @endif
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$sheets" />
    </x-ui.card>

    @if($legacy->total())
        <x-ui.card class="space-y-3">
            <h3 class="font-bold">{{ __('attendance.legacy') }}</h3>
            <x-ui.table :columns="[__('attendance.date'), __('attendance.child'), __('attendance.status'), __('attendance.actions')]" :caption="__('attendance.legacy')">
                @foreach($legacy as $record)
                    <tr>
                        <x-ui.table-cell :label="__('attendance.date')">{{ $record->date->translatedFormat('M j, Y') }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('attendance.child')">{{ $record->student->name }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('attendance.status')">
                            <x-attendance.mark :status="$record->recordedStatus()" />
                            @if($record->latestCorrection)
                                <x-ui.badge>{{ $record->latestCorrection->status->label() }}</x-ui.badge>
                            @endif
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="__('attendance.actions')">
                            <x-ui.button variant="secondary" size="sm" :href="route('teacher.attendance.corrections.show', $record)">
                                {{ $record->latestCorrection?->status === \App\Modules\Attendance\Enums\CorrectionStatus::Pending
                                    ? __('attendance.correction_history') : __('attendance.request_correction') }}
                            </x-ui.button>
                        </x-ui.table-cell>
                    </tr>
                @endforeach
            </x-ui.table>
            <x-school-year.pagination :paginator="$legacy" />
        </x-ui.card>
    @endif
</div>
@endsection
