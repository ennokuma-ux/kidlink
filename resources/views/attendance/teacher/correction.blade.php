@extends('layouts.teacher')

@section('title', __('attendance.correction_title'))
@section('page-title', __('attendance.title'))
@section('inline-feedback', '1')

@section('content')
<div class="mx-auto max-w-3xl space-y-5">
    <x-ui.page-header :title="__('attendance.correction_title')" :subtitle="$record->student->name.' | '.$record->date->translatedFormat('l, F j, Y')">
        <x-slot:actions>
            @if($record->attendance_sheet_id)
                <x-ui.button variant="secondary" :href="route('teacher.attendance.sheets.show', $record->attendance_sheet_id)">{{ __('attendance.open_sheet') }}</x-ui.button>
            @else
                <x-ui.button variant="secondary" :href="route('teacher.attendance.history', ['month' => $record->date->format('Y-m')])">{{ __('attendance.history_title') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>
    @include('attendance.partials.feedback')

    <x-ui.card class="space-y-3">
        <h3 class="font-bold">{{ __('attendance.current') }}</h3>
        <div class="flex flex-wrap items-center gap-2">
            <x-attendance.mark :status="$record->recordedStatus()" />
            @if($record->proof_path)
                <x-attendance.proof :url="route('attendance.proof.record', $record)" />
            @endif
            @if($record->arrival_time)
                <span class="text-sm">{{ __('attendance.arrival_time') }} {{ substr($record->arrival_time, 0, 5) }}</span>
            @endif
            @if($record->corrected_at)
                <x-ui.badge variant="info">{{ __('attendance.corrected') }}</x-ui.badge>
            @endif
        </div>
        @if($record->reason)
            <p class="whitespace-pre-wrap break-words">{{ $record->reason }}</p>
        @endif
    </x-ui.card>

    @if($hasPending)
        <x-ui.alert variant="info">{{ __('attendance.errors.pending') }}</x-ui.alert>
    @else
        <x-ui.card class="space-y-3">
            <h3 class="font-bold">{{ __('attendance.request_correction') }}</h3>
            <form method="POST" enctype="multipart/form-data" action="{{ route('teacher.attendance.corrections.store', $record) }}" class="space-y-4"
                x-data="{ status: @js(old('status', $record->status)), late: @js(\App\Modules\Attendance\Enums\AttendanceStatus::Late->value), excused: @js(\App\Modules\Attendance\Enums\AttendanceStatus::Excused->value) }">
                @csrf
                <fieldset class="min-w-0 space-y-2">
                    <legend class="text-sm font-semibold">{{ __('attendance.new_status') }}</legend>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $choice)
                            <x-attendance.choice :status="$choice" name="status" :current="old('status', $record->status)" x-model="status" required />
                        @endforeach
                    </div>
                    @error('status') <p class="text-sm font-semibold text-kl-danger">{{ $message }}</p> @enderror
                </fieldset>
                <div x-show="status === late">
                    <x-ui.field type="time" name="arrival_time" :label="__('attendance.arrival_time')" :value="old('arrival_time', substr($record->arrival_time ?? '', 0, 5))" />
                </div>
                <div x-show="status === excused">
                    <x-ui.field type="file" name="proof" :label="__('attendance.proof')" accept=".jpg,.jpeg,.png"
                        :help="__('attendance.proof_hint', ['limit' => \App\Support\FileSize::megabytesFromKilobytes(config('kidlink.attendance.proof_max_kb'))])" />
                </div>
                <x-ui.field as="textarea" name="reason" :label="__('attendance.change_reason')" rows="3" :maxlength="config('kidlink.attendance.reason_limit')" required>{{ is_string(old('reason')) ? old('reason') : '' }}</x-ui.field>
                <x-ui.button type="submit">{{ __('attendance.request_correction') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif

    <section class="space-y-3">
        <h3 class="text-lg font-bold">{{ __('attendance.correction_history') }}</h3>
        @forelse($history as $correction)
            <x-ui.card class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-semibold">{{ $correction->created_at->translatedFormat('M j, Y H:i') }}</p>
                    <x-ui.badge>{{ $correction->status->label() }}</x-ui.badge>
                </div>
                @include('attendance.partials.proposal')
                <p class="text-sm text-kl-ink-muted">{{ __('attendance.requested_by', ['name' => $correction->requester?->full_name ?? __('attendance.unavailable')]) }}</p>
                @if($correction->reviewed_at)
                    <p class="text-sm text-kl-ink-muted">{{ __('attendance.reviewed_by', ['name' => $correction->reviewer?->full_name ?? __('attendance.unavailable')]) }} | {{ $correction->reviewed_at->translatedFormat('M j, Y H:i') }}</p>
                @endif
            </x-ui.card>
        @empty
            <x-ui.empty-state :message="__('attendance.empty_corrections')" />
        @endforelse
        <x-school-year.pagination :paginator="$history" />
    </section>
</div>
@endsection
