@extends('layouts.teacher')

@section('title', __('teacher.participation_title'))
@section('page-title', __('teacher.participation_title'))

@section('content')
<div class="mb-6">
    <a href="{{ route('teacher.activities.index', ['week' => $activity->week_start ? \Illuminate\Support\Carbon::parse($activity->week_start)->startOfWeek(\Illuminate\Support\Carbon::MONDAY)->toDateString() : null]) }}"
       class="text-sm text-kl-primary hover:text-kl-info font-medium">&larr; {{ __('teacher.back_to_planner') }}</a>
</div>

<x-ui.card class="mb-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-kl-ink">{{ $activity->title }}</h2>
            <p class="text-sm text-kl-ink-muted mt-1">
                {{ $activity->type }} &middot; {{ $activity->day_of_week }}
                {{ substr($activity->start_time, 0, 5) }} - {{ substr($activity->end_time, 0, 5) }}
                @if($activity->group_name) &middot; {{ $activity->group_name }} @endif
            </p>
        </div>
        <div class="flex gap-4 text-center">
            <div>
                <p class="text-xl font-bold text-kl-ink">{{ $stats['participating'] }}</p>
                <p class="text-xs text-kl-ink-muted">{{ __('teacher.participating') }}</p>
            </div>
            <div>
                <p class="text-xl font-bold text-kl-primary">{{ $stats['scored'] }}</p>
                <p class="text-xs text-kl-ink-muted">{{ __('teacher.scored') }}</p>
            </div>
            <div>
                <p class="text-xl font-bold text-kl-success">{{ $stats['average'] !== null ? $stats['average'] : '--' }}</p>
                <p class="text-xs text-kl-ink-muted">{{ __('teacher.average') }}</p>
            </div>
        </div>
    </div>
</x-ui.card>

<form method="GET" action="{{ route('teacher.activities.participation', $activity) }}" class="mb-4 flex flex-wrap items-end gap-3">
    <x-records.filters :sections="$sections" />
    <x-ui.filter-actions :reset="route('teacher.activities.participation', $activity)" />
</form>

@if ($students->isEmpty())
    <x-ui.card><x-ui.empty-state :message="__('teacher.no_students_to_record')" /></x-ui.card>
@else
    @if ($errors->any())
        <div class="mb-4 p-3 rounded-lg bg-kl-danger-container border border-kl-border text-sm text-kl-on-danger-container">
            <ul class="list-disc pl-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('teacher.activities.participation.save', ['activity' => $activity] + request()->only('section', 'age_group', 'page')) }}">
        @csrf @method('PUT')
        <x-ui.table :caption="__('teacher.participation_title')" :columns="[__('teacher.took_part'), __('teacher.student'), __('teacher.score'), __('teacher.feedback')]">
            @foreach($students as $student)
                @php($record = $records->get($student->id))
                <tr role="row" class="align-top">
                    <x-ui.table-cell :label="__('teacher.took_part')">
                        <input type="hidden" name="shown[]" value="{{ $student->id }}">
                        <input type="checkbox" name="participating[]" value="{{ $student->id }}" aria-label="{{ __('teacher.took_part') }}: {{ $student->name }}"
                               class="participation-toggle w-5 h-5 rounded border-kl-border-soft text-kl-primary focus:ring-kl-primary"
                               @checked($record)>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('teacher.student')">
                        <span class="font-medium text-kl-ink">{{ $student->first_name }} {{ $student->last_name }}</span>
                        <x-records.label :token="$student->section_token">{{ $student->section_display }}</x-records.label>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('teacher.score')">
                        <input type="number" name="score[{{ $student->id }}]" min="0" max="100" aria-label="{{ __('teacher.score') }}: {{ $student->name }}"
                               value="{{ old('score.'.$student->id, $record?->score) }}"
                               data-score class="kl-control participation-field max-w-24 disabled:bg-kl-surface-muted disabled:text-kl-ink-muted">
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="__('teacher.feedback')">
                        <input type="text" name="feedback[{{ $student->id }}]" maxlength="1000" aria-label="{{ __('teacher.feedback') }}: {{ $student->name }}"
                               value="{{ old('feedback.'.$student->id, $record?->feedback) }}"
                               data-feedback placeholder="{{ __('teacher.optional_note') }}"
                               class="kl-control participation-field disabled:bg-kl-surface-muted disabled:text-kl-ink-muted">
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-kl-ink-muted">{{ __('teacher.unchecking_removes_record') }}</p>
            <x-ui.button type="submit">{{ __('teacher.save_participation') }}</x-ui.button>
        </div>
    </form>
    <x-school-year.pagination :paginator="$students" />
@endif
@endsection

@push('scripts')
<script>
// Enables score and feedback fields only for children marked as participating.
function syncParticipationFields() {
    document.querySelectorAll('input[name="participating[]"]').forEach(toggle => {
        const row = toggle.closest('tr');
        row.querySelectorAll('[data-score], [data-feedback]').forEach(field => {
            field.disabled = !toggle.checked;
        });
    });
}

document.querySelectorAll('input[name="participating[]"]').forEach(toggle => {
    toggle.addEventListener('change', syncParticipationFields);
});

syncParticipationFields();
</script>
@endpush
