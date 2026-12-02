@extends('layouts.teacher')

@section('title', __('attendance.title'))
@section('page-title', __('attendance.title'))
@section('inline-feedback', '1')

@section('content')
<div class="mx-auto max-w-5xl space-y-5">
    <x-ui.page-header :title="__('attendance.day_title')" :subtitle="isset($date) ? $date->translatedFormat('l, F j, Y') : null">
        <x-slot:actions>
            @isset($section)
                <x-ui.badge variant="warning">{{ \App\Modules\Attendance\Enums\SheetStatus::Draft->label() }}</x-ui.badge>
            @endisset
            <x-ui.button variant="secondary" :href="route('teacher.attendance.history')">{{ __('attendance.history_title') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    @include('attendance.partials.feedback')

    @isset($section)
        <x-ui.card class="space-y-4">
            <x-attendance.section-picker :sections="$sections" :current="$section" target="teacher.attendance.index"
                :filters="['date' => $date->toDateString()]" />
            <form method="GET" action="{{ route('teacher.attendance.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="section" value="{{ $section->id }}">
                <x-ui.field type="date" name="date" :label="__('attendance.date')" :value="$date->toDateString()" :max="today()->toDateString()" />
                <x-ui.field type="search" name="search" :label="__('attendance.search')" :value="$search" />
                <x-ui.button type="submit" variant="secondary">{{ __('attendance.view_day') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endisset

    @if(! $problem && $alreadyRecorded && $total > 0)
        <x-ui.alert variant="info">{{ trans_choice('attendance.already_marked', $alreadyRecorded) }}</x-ui.alert>
    @endif

    @if($problem)
        <x-ui.alert variant="warning">{{ $problem }}</x-ui.alert>
    @elseif($children->isEmpty())
        <x-ui.card>
            <x-ui.empty-state :message="$alreadyRecorded && $total === 0 ? __('attendance.no_remaining') : ($total === 0 ? __('attendance.empty_roster') : __('attendance.empty_search'))" />
            @if($sheet)
                <x-ui.button :href="route('teacher.attendance.sheets.review', $sheet)">{{ __('attendance.review') }}</x-ui.button>
            @endif
        </x-ui.card>
    @else
        <form method="POST" action="{{ route('teacher.attendance.draft.save') }}" class="space-y-4" data-attendance-draft
            data-marked-elsewhere="{{ $marked - $draftMarks->count() }}" data-total="{{ $total }}"
            data-progress-label="{{ __('attendance.progress', ['marked' => ':marked', 'total' => ':total']) }}"
            data-present-value="{{ \App\Modules\Attendance\Enums\AttendanceStatus::Present->value }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="section_id" value="{{ $section->id }}">
            <input type="hidden" name="revision" value="{{ $sheet?->revision ?? 0 }}">
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            <input type="hidden" name="search" value="{{ $search }}">
            <input type="hidden" name="page" value="{{ $children->currentPage() }}">

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-semibold text-kl-ink" aria-live="polite" data-attendance-progress>{{ __('attendance.progress', compact('marked', 'total')) }}</p>
                    <progress class="w-44 accent-kl-accent" value="{{ $marked }}" max="{{ $total }}" aria-label="{{ __('attendance.progress', compact('marked', 'total')) }}" data-attendance-meter></progress>
                </div>
                <div class="hidden" data-attendance-js>
                    <x-ui.button variant="secondary" data-attendance-fill>{{ __('attendance.mark_present') }}</x-ui.button>
                </div>
            </div>

            @foreach($children as $child)
                @php
                    $draft = $draftMarks->get($child->id);
                    $key = 'marks.'.$child->id;
                    $status = $errors->has('revision') ? $draft?->status->value : old($key.'.status', $draft?->status->value);
                    $reason = $errors->has('revision') ? $draft?->reason : old($key.'.reason', $draft?->reason);
                    $arrival = substr($draft?->arrival_time ?? '', 0, 5);
                @endphp
                <x-ui.card data-attendance-row :data-child-id="$child->id">
                    <fieldset class="min-w-0 space-y-3">
                        <legend class="mb-3">
                            <span class="flex items-center gap-3 font-bold text-kl-ink">
                                <x-ui.avatar :student="$child" alt="" />
                                {{ $child->name }}
                            </span>
                        </legend>
                        <input type="hidden" name="marks[{{ $child->id }}][status]" value="">
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $choice)
                                <label class="cursor-pointer">
                                    <input type="radio" class="peer sr-only" name="marks[{{ $child->id }}][status]" value="{{ $choice->value }}"
                                        @checked($status === $choice->value)>
                                    <span class="kl-touch flex items-center justify-center gap-2 rounded-xl border border-kl-border px-2 text-sm font-semibold text-kl-ink hover:bg-kl-surface-muted peer-checked:border-kl-accent peer-checked:bg-kl-accent peer-checked:text-kl-on-accent peer-focus-visible:ring-2 peer-focus-visible:ring-kl-info">
                                        <x-icon :name="$choice->icon()" class="size-5" />
                                        {{ $choice->label() }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <div class="max-w-xs" data-attendance-detail="{{ \App\Modules\Attendance\Enums\AttendanceStatus::Late->value }}">
                            <x-ui.field type="time" name="marks[{{ $child->id }}][arrival_time]" :label="__('attendance.arrival_time')"
                                :error-key="$key.'.arrival_time'" :help="__('attendance.cutoff_hint', ['time' => $settings['attendance_late_cutoff']])"
                                :value="$errors->has('revision') ? $arrival : old($key.'.arrival_time', $arrival)" />
                        </div>
                        <div data-attendance-detail="{{ \App\Modules\Attendance\Enums\AttendanceStatus::Excused->value }}">
                            <x-ui.field as="textarea" name="marks[{{ $child->id }}][reason]" :label="__('attendance.excuse_reason')"
                                :error-key="$key.'.reason'" rows="2" :maxlength="config('kidlink.attendance.reason_limit')">{{ is_string($reason) ? $reason : '' }}</x-ui.field>
                        </div>
                        <div class="hidden" data-attendance-js>
                            <x-ui.button variant="ghost" size="sm" data-attendance-clear>{{ __('attendance.clear_mark') }}</x-ui.button>
                        </div>
                    </fieldset>
                </x-ui.card>
            @endforeach

            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-ui.button type="submit" variant="secondary">{{ __('attendance.save') }}</x-ui.button>
                <x-ui.button type="submit" name="review" value="1">{{ __('attendance.review') }}</x-ui.button>
            </div>
        </form>
        <x-school-year.pagination :paginator="$children" />
        @push('scripts')
            <script src="{{ \App\Support\Asset::v('js/attendance-sheet.js') }}"></script>
        @endpush
    @endif
</div>
@endsection
