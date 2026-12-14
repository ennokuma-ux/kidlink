@extends('layouts.admin')

@section('title', __('attendance.corrections_title'))
@section('page-title', __('attendance.corrections_title'))
@section('page-subtitle', __('admin_revision.correction_sub'))
@section('inline-feedback', '1')

@section('content')
@php
    use App\Modules\Attendance\Enums\CorrectionStatus;

    $statusFilters = \Illuminate\Support\Arr::only($filters, ['date', 'search']);
    $chips = [[
        'label' => __('attendance.all_statuses'), 'count' => array_sum($counts),
        'href' => route('admin.attendance.corrections.index', $statusFilters), 'active' => !isset($filters['status']),
    ]];
    foreach (CorrectionStatus::cases() as $status) {
        $chips[] = [
            'label' => $status->label(), 'count' => $counts[$status->value] ?? 0, 'variant' => $status->variant(),
            'href' => route('admin.attendance.corrections.index', $statusFilters + ['status' => $status->value]),
            'active' => ($filters['status'] ?? null) === $status->value,
        ];
    }
    $columns = [__('attendance.child'), __('admin_revision.requested_change'), __('attendance.change_reason'), __('attendance.status'), __('school_year.actions')];
@endphp

<div class="space-y-6">
    @include('attendance.partials.feedback')
    <x-ui.chips :items="$chips" :label="__('attendance.status')" />
    <x-ui.card>
        <form method="GET" action="{{ route('admin.attendance.corrections.index') }}" class="flex flex-wrap items-end gap-3">
            <x-ui.field as="select" name="status" :label="__('attendance.status')">
                <option value="">{{ __('attendance.all_statuses') }}</option>
                @foreach(CorrectionStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-ui.field>
            <x-ui.field type="date" name="date" :label="__('attendance.date')" :value="request('date')" />
            <x-ui.field type="search" name="search" :label="__('attendance.search')" :value="request('search')" />
            <x-ui.button type="submit" variant="secondary">{{ __('attendance.filter') }}</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card :title="__('admin_revision.correction_requests')">
        <x-ui.table :columns="$columns" :caption="__('admin_revision.correction_requests')" :is-empty="$corrections->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('attendance.empty_queue')" /></x-slot:empty>
            @foreach($corrections as $correction)
                <tr role="row">
                    <x-ui.table-cell :label="$columns[0]">
                        <p class="font-semibold">{{ $correction->attendance->student->name }}</p>
                        <p>{{ $correction->attendance->sheet?->section->display_name ?? __('attendance.legacy') }}</p>
                        <time>{{ $correction->attendance->date->translatedFormat('M j, Y') }}</time>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[1]">
                        <p class="font-mono">@include('attendance.partials.change-label')</p>
                        <details class="mt-1">
                            <summary class="kl-touch kl-focus flex cursor-pointer items-center font-semibold text-kl-primary">{{ __('audit.details') }}</summary>
                            @include('attendance.partials.proposal')
                            <p class="mt-2 text-kl-ink-muted">{{ __('attendance.requested_by', ['name' => $correction->requester?->full_name ?? __('attendance.unavailable')]) }} &middot; <time>{{ $correction->created_at->translatedFormat('M j, Y H:i') }}</time></p>
                        </details>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[2]" class="whitespace-pre-wrap break-words">{{ $correction->reason }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[3]"><x-ui.badge :variant="$correction->status->variant()">{{ $correction->status->label() }}</x-ui.badge></x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[4]">
                        @if($correction->status === CorrectionStatus::Pending)
                            <div class="flex flex-wrap gap-2">
                                <x-ui.confirm variant="primary" :title="__('attendance.correction_title')" :verb="__('attendance.approve')"
                                    :consequence="__('attendance.approve_consequence')" :action="route('admin.attendance.corrections.approve', $correction)">
                                    <x-ui.field as="textarea" name="review_note" :id="'approve-note-'.$correction->id"
                                        :label="__('attendance.review_note')" rows="3" :maxlength="config('kidlink.attendance.reason_limit')" />
                                </x-ui.confirm>
                                <x-ui.confirm variant="danger" :title="__('attendance.correction_title')" :verb="__('attendance.reject')"
                                    :consequence="__('attendance.reject_consequence')" :action="route('admin.attendance.corrections.reject', $correction)">
                                    <x-ui.field as="textarea" name="review_note" :id="'reject-note-'.$correction->id"
                                        :label="__('attendance.review_note')" rows="3" :maxlength="config('kidlink.attendance.reason_limit')" />
                                </x-ui.confirm>
                            </div>
                        @elseif($correction->reviewed_at)
                            <p>{{ __('attendance.reviewed_by', ['name' => $correction->reviewer?->full_name ?? __('attendance.unavailable')]) }} &middot; <time>{{ $correction->reviewed_at->translatedFormat('M j, Y H:i') }}</time></p>
                        @endif
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$corrections" />
    </x-ui.card>
</div>
@endsection
