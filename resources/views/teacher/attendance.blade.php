@extends('layouts.teacher')

@section('title', __('attendance.title'))
@section('page-title', __('attendance.title'))
@section('inline-feedback', '1')

@section('content')
<div class="space-y-6">
    <x-ui.page-header :title="$section->display_name ?? __('attendance.day_title')" :subtitle="isset($date) ? $date->translatedFormat('l, F j, Y') : null">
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
                <x-ui.filter-actions :apply="__('attendance.view_day')" :reset="route('teacher.attendance.index')" />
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
        <form method="POST" action="{{ route('teacher.attendance.draft.save') }}" class="min-w-0 space-y-4" enctype="multipart/form-data" data-attendance-draft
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
                @include('attendance.partials.status-counts')
                <x-ui.button type="submit" name="review" value="1">{{ __('cdw.submit_roll_call') }}</x-ui.button>
            </div>

            <x-ui.card :title="__('cdw.check_in')">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold text-kl-ink" aria-live="polite" data-attendance-progress>{{ __('attendance.progress', compact('marked', 'total')) }}</p>
                        <progress class="w-44 accent-kl-accent" value="{{ $marked }}" max="{{ $total }}" aria-label="{{ __('attendance.progress', compact('marked', 'total')) }}" data-attendance-meter></progress>
                    </div>
                    <div class="hidden" data-attendance-js>
                        <x-ui.button variant="secondary" data-attendance-fill>{{ __('attendance.mark_present') }}</x-ui.button>
                    </div>
                </div>

                <x-ui.table :caption="__('cdw.check_in')" :columns="[__('attendance.child'), __('attendance.arrival_time'), __('attendance.status'), __('attendance.actions')]">
                    @foreach($children as $child)
                        @php
                            $draft = $draftMarks->get($child->id);
                            $key = 'marks.'.$child->id;
                            $status = $errors->has('revision') ? $draft?->status->value : old($key.'.status', $draft?->status->value);
                            $reason = $errors->has('revision') ? $draft?->reason : old($key.'.reason', $draft?->reason);
                            $arrival = substr($draft?->arrival_time ?? '', 0, 5);
                        @endphp
                        <tr role="row" data-attendance-row data-child-id="{{ $child->id }}" data-saved-status="{{ $draft?->status->value }}">
                            <x-ui.table-cell :label="__('attendance.child')">
                                <span id="attendance-child-{{ $child->id }}" class="flex items-center gap-2 font-semibold">
                                    <x-ui.avatar :student="$child" alt="" />
                                    {{ $child->name }}
                                </span>
                            </x-ui.table-cell>
                            <x-ui.table-cell :label="__('attendance.arrival_time')" mono>
                                <div class="max-w-xs" data-attendance-detail="{{ \App\Modules\Attendance\Enums\AttendanceStatus::Late->value }}">
                                    <x-ui.field type="time" name="marks[{{ $child->id }}][arrival_time]" :label="__('attendance.arrival_time')"
                                        :error-key="$key.'.arrival_time'" :help="__('attendance.cutoff_hint', ['time' => $settings['attendance_late_cutoff']])"
                                        :value="$errors->has('revision') ? $arrival : old($key.'.arrival_time', $arrival)" />
                                </div>
                            </x-ui.table-cell>
                            <x-ui.table-cell :label="__('attendance.status')">
                                <fieldset aria-labelledby="attendance-child-{{ $child->id }}" class="w-full min-w-40">
                                    <input type="hidden" name="marks[{{ $child->id }}][status]" value="">
                                    <div class="grid grid-cols-2 gap-2">
                                        @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $choice)
                                            <x-attendance.choice :status="$choice" name="marks[{{ $child->id }}][status]" :current="$status" />
                                        @endforeach
                                    </div>
                                </fieldset>
                            </x-ui.table-cell>
                            <x-ui.table-cell :label="__('attendance.actions')">
                                <div data-attendance-detail="{{ \App\Modules\Attendance\Enums\AttendanceStatus::Excused->value }}">
                                    <x-ui.field as="textarea" name="marks[{{ $child->id }}][reason]" :label="__('attendance.excuse_reason')"
                                        :error-key="$key.'.reason'" rows="2" :maxlength="config('kidlink.attendance.reason_limit')">{{ is_string($reason) ? $reason : '' }}</x-ui.field>
                                    <div class="mt-3 flex flex-wrap items-end gap-3">
                                        @if($draft?->proof_path)
                                            <x-attendance.proof :url="route('attendance.proof.draft', $draft)" />
                                        @endif
                                        <x-ui.field type="file" name="marks[{{ $child->id }}][proof]" :label="__('attendance.proof')"
                                            :error-key="$key.'.proof'" accept=".jpg,.jpeg,.png"
                                            :help="__('attendance.proof_hint', ['limit' => \App\Support\FileSize::megabytesFromKilobytes(config('kidlink.attendance.proof_max_kb'))])"
                                            :data-proof-required="config('kidlink.attendance.excused_proof_required') && ! $draft?->proof_path ? 'true' : 'false'" />
                                    </div>
                                </div>
                                <div class="hidden" data-attendance-js>
                                    <x-ui.button variant="ghost" size="sm" data-attendance-clear>{{ __('attendance.clear_mark') }}</x-ui.button>
                                </div>
                            </x-ui.table-cell>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>

            @include('attendance.partials.draft-actions')
        </form>
        <div class="pb-4">
            <x-school-year.pagination :paginator="$children" />
        </div>
        @push('scripts')
            <script src="{{ \App\Support\Asset::v('js/attendance-sheet.js') }}"></script>
        @endpush
    @endif
</div>
@endsection
