@extends('layouts.teacher')

@section('title', __('attendance.review_title'))
@section('page-title', __('attendance.title'))
@section('inline-feedback', '1')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <x-ui.page-header :title="__('attendance.review_title')" :subtitle="$sheet->section->display_name.' | '.$sheet->date->translatedFormat('l, F j, Y')">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('teacher.attendance.index', ['section' => $sheet->section_id, 'date' => $sheet->date->toDateString()])">
                {{ __('attendance.back_to_draft') }}
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    @include('attendance.partials.feedback')

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status)
            <x-ui.card class="space-y-2">
                <x-attendance.mark :status="$status" />
                <p class="text-2xl font-bold">{{ $counts[$status->value] ?? 0 }}</p>
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.card class="space-y-3">
        <h3 class="font-bold">{{ __('attendance.review_exceptions') }}</h3>
        @if($exceptions->isEmpty())
            <x-ui.empty-state :message="__('attendance.no_exceptions')" />
        @else
            <ul class="divide-y divide-kl-border/40">
                @foreach($exceptions as $mark)
                    <li class="flex flex-wrap items-center gap-3 py-2">
                        <span class="font-semibold">{{ $mark->student->name }}</span>
                        <x-attendance.mark :status="$mark->status" />
                        @if($mark->proof_path)
                            <x-attendance.proof :url="route('attendance.proof.draft', $mark)" />
                        @endif
                        @if($mark->arrival_time)
                            <span class="text-sm text-kl-ink-muted">{{ substr($mark->arrival_time, 0, 5) }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        <x-school-year.pagination :paginator="$exceptions" />
    </x-ui.card>

    @if($problem)
        <x-ui.alert variant="warning">{{ $problem }}</x-ui.alert>
    @else
        <x-ui.confirm class="flex justify-end" variant="primary" :title="__('attendance.review_title')" :verb="__('attendance.submit')"
            :consequence="__('attendance.locked_consequence')" :action="route('teacher.attendance.sheets.submit', $sheet)">
            <input type="hidden" name="review_token" value="{{ $reviewToken }}">
        </x-ui.confirm>
    @endif
</div>
@endsection
