@extends('layouts.admin')

@section('title', __('attendance.corrections_title'))
@section('page-title', __('attendance.corrections_title'))
@section('inline-feedback', '1')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <x-ui.page-header :title="__('attendance.corrections_title')" />
    @include('attendance.partials.feedback')
    <x-ui.card>
        <form method="GET" action="{{ route('admin.attendance.corrections.index') }}" class="flex flex-wrap items-end gap-3">
            <x-ui.field as="select" name="status" :label="__('attendance.status')">
                <option value="">{{ __('attendance.all_statuses') }}</option>
                @foreach(\App\Modules\Attendance\Enums\CorrectionStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-ui.field>
            <x-ui.field type="date" name="date" :label="__('attendance.date')" :value="request('date')" />
            <x-ui.field type="search" name="search" :label="__('attendance.search')" :value="request('search')" />
            <x-ui.button type="submit" variant="secondary">{{ __('attendance.filter') }}</x-ui.button>
        </form>
    </x-ui.card>

    @forelse($corrections as $correction)
        <x-ui.card class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="font-bold">{{ $correction->attendance->student->name }}</h3>
                    <p class="text-sm text-kl-ink-muted">
                        {{ $correction->attendance->date->translatedFormat('M j, Y') }} |
                        {{ $correction->attendance->sheet?->section->display_name ?? __('attendance.legacy') }}
                    </p>
                </div>
                <x-ui.badge :variant="$correction->status === \App\Modules\Attendance\Enums\CorrectionStatus::Pending ? 'warning' : 'neutral'">
                    {{ $correction->status->label() }}
                </x-ui.badge>
            </div>
            @include('attendance.partials.proposal')
            <p class="text-sm text-kl-ink-muted">{{ __('attendance.requested_by', ['name' => $correction->requester?->full_name ?? __('attendance.unavailable')]) }} | {{ $correction->created_at->translatedFormat('M j, Y H:i') }}</p>

            @if($correction->status === \App\Modules\Attendance\Enums\CorrectionStatus::Pending)
                <div class="flex flex-wrap justify-end gap-3">
                    <x-ui.confirm variant="danger" :title="__('attendance.correction_title')" :verb="__('attendance.reject')"
                        :consequence="__('attendance.reject_consequence')" :action="route('admin.attendance.corrections.reject', $correction)">
                        <x-ui.field as="textarea" name="review_note" :id="'reject-note-'.$correction->id"
                            :label="__('attendance.review_note')" rows="3" :maxlength="config('kidlink.attendance.reason_limit')" />
                    </x-ui.confirm>
                    <x-ui.confirm variant="success" :title="__('attendance.correction_title')" :verb="__('attendance.approve')"
                        :consequence="__('attendance.approve_consequence')" :action="route('admin.attendance.corrections.approve', $correction)">
                        <x-ui.field as="textarea" name="review_note" :id="'approve-note-'.$correction->id"
                            :label="__('attendance.review_note')" rows="3" :maxlength="config('kidlink.attendance.reason_limit')" />
                    </x-ui.confirm>
                </div>
            @elseif($correction->reviewed_at)
                <p class="text-sm text-kl-ink-muted">{{ __('attendance.reviewed_by', ['name' => $correction->reviewer?->full_name ?? __('attendance.unavailable')]) }} | {{ $correction->reviewed_at->translatedFormat('M j, Y H:i') }}</p>
            @endif
        </x-ui.card>
    @empty
        <x-ui.empty-state :message="__('attendance.empty_queue')" />
    @endforelse
    <x-school-year.pagination :paginator="$corrections" />
</div>
@endsection
