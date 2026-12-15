@extends('layouts.teacher')

@section('title', __('teacher.activities_title'))
@section('page-title', __('teacher.activities_title'))
@section('page-subtitle', __('cdw.planner_subtitle'))

@section('content')
@php
    $oldActivityId = old('_activity_id');
    $oldActivityTitle = old('title', '');
    $oldActivityType = old('type', '');
    $oldActivityDate = old('scheduled_on', '');
    $oldActivityStart = old('start_time', '');
    $oldActivityEnd = old('end_time', '');
    $oldTargetMode = old('target_mode', 'section');
    $oldGroupName = old('group_name', '');
    $oldTargetStudentIds = array_map('intval', old('target_student_ids', []));
@endphp
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <x-ui.badge variant="warning">{{ __('cdw.today_date', ['date' => today()->translatedFormat('M j, Y')]) }}</x-ui.badge>
    <x-ui.button onclick="document.getElementById('addActivityModal').classList.remove('hidden')">
        <x-icon name="add-circle" class="size-4" />{{ __('teacher.add_activity') }}
    </x-ui.button>
</div>
<form method="GET" action="{{ route('teacher.activities.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
    <input type="hidden" name="week" value="{{ $weekStart->toDateString() }}">
    <x-records.filters :sections="$sections" />
    <x-profiling.field as="select" field="type" :label="__('teacher.type')" :placeholder="__('teacher.all_types')"
        :options="\App\Modules\Activities\ActivityType::cases()" :values="request()->only('type')" />
    <x-ui.button type="submit" variant="secondary">{{ __('audit.filter') }}</x-ui.button>
</form>
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div class="flex items-center gap-2">
        <a href="{{ route('teacher.activities.index', ['week' => $prevWeek] + request()->only('section', 'age_group', 'type')) }}"
           class="px-3 py-2 border border-kl-border-soft rounded-lg text-kl-ink hover:bg-kl-surface-muted transition text-sm">&larr; {{ __('teacher.prev') }}</a>

        <div class="px-4 py-2 bg-kl-surface rounded-lg border border-kl-border-soft shadow-sm text-center">
            <span class="font-semibold text-kl-ink">{{ $weekStart->format('M j') }} &ndash; {{ $weekEnd->format('M j, Y') }}</span>
            @unless ($isCurrentWeek)
                <span class="ml-2 px-2 py-0.5 rounded text-xs font-medium bg-kl-warning-container text-kl-ink">{{ __('teacher.planning_ahead') }}</span>
            @endunless
        </div>

        <a href="{{ route('teacher.activities.index', ['week' => $nextWeek] + request()->only('section', 'age_group', 'type')) }}"
           class="px-3 py-2 border border-kl-border-soft rounded-lg text-kl-ink hover:bg-kl-surface-muted transition text-sm">{{ __('teacher.next') }} &rarr;</a>

        @unless ($isCurrentWeek)
            <a href="{{ route('teacher.activities.index') }}"
               class="px-3 py-2 text-sm text-kl-primary hover:text-kl-info font-medium">{{ __('teacher.this_week') }}</a>
        @endunless
    </div>

</div>

<div class="mb-6 flex flex-wrap gap-2">
    <x-ui.badge variant="info">{{ __('teacher.activities_this_week') }} &middot; {{ $stats['total'] }}</x-ui.badge>
    <x-ui.badge variant="success">{{ __('teacher.completed') }} &middot; {{ $stats['completed'] }}</x-ui.badge>
    <x-ui.badge variant="warning">{{ __('teacher.pending') }} &middot; {{ $stats['pending'] }}</x-ui.badge>
</div>
@if ($stats['total'] === 0)
    <x-ui.card class="mb-6"><x-ui.empty-state :message="__('teacher.no_activities_this_week')" /></x-ui.card>
@endif

<x-ui.card class="mb-4">
<div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-3">
    @foreach($days as $offset => $day)
        @php($date = $weekStart->copy()->addDays($offset))
        <div class="overflow-hidden rounded-2xl border border-kl-border-soft {{ $date->isToday() ? 'border-kl-primary' : '' }}">
            <div class="text-center py-3 font-semibold {{ $date->isToday() ? 'bg-kl-primary text-kl-on-primary' : 'bg-kl-border-soft text-kl-ink' }}">
                {{ $date->translatedFormat('D') }}
                <span class="block text-xs font-normal opacity-80">{{ $date->translatedFormat('M j') }}</span>
            </div>
            <div class="p-3 space-y-2 min-h-[200px]">
                @forelse(($activities[$day] ?? collect()) as $activity)
                @php($type = \App\Modules\Activities\ActivityType::tryFrom($activity->type))
                <x-ui.tile :title="$activity->title" :variant="$type?->variant() ?? 'neutral'" class="activity-card"
                     data-type="{{ $activity->type }}"
                     data-id="{{ $activity->id }}"
                     data-title="{{ $activity->title }}"
                     data-day="{{ $activity->day_of_week }}"
                     data-start="{{ substr($activity->start_time, 0, 5) }}"
                     data-end="{{ substr($activity->end_time, 0, 5) }}"
                     data-group="{{ $activity->group_name }}"
                     data-mode="{{ $activity->target_mode ?? 'section' }}"
                     :data-students="json_encode(array_map('intval', $activity->target_student_ids ?? []))"
                     data-date="{{ $date->toDateString() }}"
                     data-update-url="{{ route('teacher.activities.update', $activity) }}">
                    <x-slot:eyebrow>
                        <p class="font-mono text-xs">{{ __('cdw.time_range', ['start' => substr($activity->start_time, 0, 5), 'end' => substr($activity->end_time, 0, 5)]) }}</p>
                    </x-slot:eyebrow>
                    <p class="mt-1 text-sm">{{ $type?->label() ?? $activity->type }}</p>
                    @if(($activity->target_mode ?? 'section') === 'individual')
                        @php($count = count($activity->target_student_ids ?? []))
                        <p class="text-kl-ink-muted text-xs mt-1">{{ trans_choice('cdw.children_count', $count) }}</p>
                    @elseif($activity->group_name)
                        <p class="text-kl-ink-muted text-xs mt-1">{{ __('teacher.group_label') }} {{ $activity->group_name }}</p>
                    @endif
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-kl-border-soft pt-2">
                        <form method="POST" action="{{ route('teacher.activities.toggle', $activity) }}" class="inline">
                            @csrf @method('PUT')
                            <button type="submit" class="kl-button rounded-full px-2 text-xs font-semibold hover:underline">
                                {{ $activity->is_completed ? __('teacher.completed') : __('teacher.mark_done') }}
                            </button>
                        </form>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                            <a href="{{ route('teacher.activities.participation', $activity) }}" class="kl-button inline-flex items-center px-2 text-xs font-semibold hover:underline">{{ __('teacher.record') }}</a>
                            <button type="button" onclick="openEditModal(this)" class="kl-button rounded-full px-2 text-xs font-semibold hover:underline">{{ __('teacher.edit') }}</button>
                            <form method="POST" action="{{ route('teacher.activities.destroy', $activity) }}" class="inline" data-confirm="{{ __('teacher.delete_activity_confirm') }}" data-confirm-title="{{ __('teacher.delete_activity_title') }}" data-confirm-yes="{{ __('teacher.delete') }}" data-confirm-no="{{ __('teacher.cancel') }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="kl-button rounded-full px-2 text-xs font-semibold text-kl-danger hover:underline">{{ __('teacher.delete') }}</button>
                            </form>
                        </div>
                    </div>
                </x-ui.tile>
                @empty
                <p class="text-kl-ink-muted text-xs text-center py-4">{{ __('teacher.no_activities') }}</p>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
</x-ui.card>

<x-school-year.pagination :paginator="$activityPage" />

{{-- Interactive calendar: click any date to jump to its week --}}
<div class="mt-8 bg-kl-surface rounded-xl shadow-sm p-6 w-full"
     x-data="activityCalendar(@js($calendarDays), @js($weekStart->toDateString()), @js(route('teacher.activities.index')), @js([
        'today' => __('teacher.calendar_today'), 'go' => __('teacher.calendar_go'), 'none' => __('teacher.calendar_none'),
        'one' => __('teacher.calendar_activity'), 'many' => __('teacher.calendar_activities'), 'done' => __('teacher.calendar_done'),
     ]))">
    <div class="flex items-center justify-between mb-4">
        <button type="button" @click="shift(-1)" class="w-9 h-9 rounded-lg border border-kl-border-soft hover:bg-kl-surface-muted text-kl-ink" aria-label="{{ __('cdw.previous_month') }}">&lsaquo;</button>
        <h2 class="font-semibold text-kl-ink" x-text="monthLabel"></h2>
        <button type="button" @click="shift(1)" class="w-9 h-9 rounded-lg border border-kl-border-soft hover:bg-kl-surface-muted text-kl-ink" aria-label="{{ __('cdw.next_month') }}">&rsaquo;</button>
    </div>
    <div class="grid grid-cols-7 text-center text-xs font-semibold uppercase text-kl-ink-muted mb-1">
        @for($offset = 0; $offset < \Carbon\CarbonInterface::DAYS_PER_WEEK; $offset++)
            <span>{{ $weekStart->copy()->addDays($offset)->translatedFormat('D') }}</span>
        @endfor
    </div>
    <div class="grid grid-cols-7 gap-y-1">
        <template x-for="cell in cells" :key="cell.date">
            <button type="button" @click="go(cell.date)" @mouseenter="hover = cell.date" @mouseleave="hover = null" :title="describe(cell.date)"
                    class="relative h-12 md:h-16 text-sm transition hover:bg-kl-info-container flex flex-col items-center justify-start pt-1.5"
                    :class="{ 'text-kl-ink-muted': !cell.inMonth, 'text-kl-ink': cell.inMonth, 'bg-kl-warning-container': cell.inWeek, 'rounded-l-lg': cell.weekStart, 'rounded-r-lg': cell.weekEnd }">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full" :class="cell.today ? 'ring-2 ring-kl-primary font-bold' : ''" x-text="cell.day"></span>
                <span x-show="days[cell.date]" class="mt-0.5 flex items-center gap-1">
                    <span class="block w-2 h-2 rounded-full" :class="days[cell.date] && days[cell.date].done === days[cell.date].total ? 'bg-kl-success' : 'bg-kl-primary'"></span>
                    <span class="hidden md:inline text-xs text-kl-ink-muted" x-text="days[cell.date] ? days[cell.date].total + ' ' + (days[cell.date].total === 1 ? labels.one : labels.many) : ''"></span>
                </span>
            </button>
        </template>
    </div>
    <div class="mt-4 pt-3 border-t border-kl-border-soft flex items-center justify-between text-xs text-kl-ink-muted min-h-[2rem]">
        <span x-text="hover ? describe(hover) : ''"></span>
        <button type="button" @click="go(todayStr)" class="font-medium text-kl-primary hover:text-kl-info" x-text="labels.today"></button>
    </div>
</div>

<div id="addActivityModal" role="dialog" aria-modal="true" aria-labelledby="addActivityTitle" class="fixed inset-0 bg-kl-identity-navy/50 flex items-start sm:items-center justify-center z-50 hidden p-4 overflow-y-auto">
    <div class="bg-kl-surface rounded-3xl p-5 sm:p-8 w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-6">
            <h3 id="addActivityTitle" class="text-xl font-bold text-kl-ink">{{ __('teacher.new_activity') }}</h3>
            <button onclick="this.closest('#addActivityModal').classList.add('hidden')" class="kl-button rounded-full text-kl-ink-muted hover:bg-kl-surface-muted text-2xl" type="button" aria-label="{{ __('cdw.close') }}">&times;</button>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-kl-danger-container border border-kl-border text-sm text-kl-on-danger-container">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('teacher.activities.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-kl-ink mb-2">{{ __('teacher.title') }}</label>
                <input aria-label="{{ __('teacher.title') }}" type="text" name="title" required maxlength="255" value="{{ old('title') }}" class="kl-control">
            </div>
            <div>
                <label class="block text-sm font-medium text-kl-ink mb-2">{{ __('teacher.type') }}</label>
                <select aria-label="{{ __('teacher.type') }}" name="type" required class="kl-control">
                    @foreach(\App\Modules\Activities\ActivityType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.field name="scheduled_on" type="date" :label="__('records.date')"
                :min="$minimumDate" :value="old('scheduled_on', max($minimumDate, $weekStart->toDateString()))" required />
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-kl-ink mb-2">{{ __('teacher.start_time') }}</label>
                    <input aria-label="{{ __('teacher.start_time') }}" type="time" name="start_time" required value="{{ old('start_time') }}" class="kl-control">
                </div>
                <div>
                    <label class="block text-sm font-medium text-kl-ink mb-2">{{ __('teacher.end_time') }}</label>
                    <input aria-label="{{ __('teacher.end_time') }}" type="time" name="end_time" required value="{{ old('end_time') }}" class="kl-control">
                </div>
            </div>
            @include('teacher.partials.activity-target', ['prefix' => 'add'])
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="this.closest('#addActivityModal').classList.add('hidden')" class="kl-button px-6 py-2.5 border border-kl-border-soft rounded-full text-kl-ink hover:bg-kl-surface-muted transition">{{ __('teacher.cancel') }}</button>
                <button type="submit" class="kl-button px-6 py-2.5 bg-kl-primary text-kl-on-primary rounded-full hover:bg-kl-info transition font-medium">{{ __('teacher.add_activity') }}</button>
            </div>
        </form>
    </div>
</div>
<div id="editActivityModal" role="dialog" aria-modal="true" aria-labelledby="editActivityTitle" class="fixed inset-0 bg-kl-identity-navy/50 flex items-start sm:items-center justify-center z-50 hidden p-4 overflow-y-auto">
    <div class="bg-kl-surface rounded-3xl p-5 sm:p-8 w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-6">
            <h3 id="editActivityTitle" class="text-xl font-bold text-kl-ink">{{ __('teacher.edit_activity') }}</h3>
            <button onclick="this.closest('#editActivityModal').classList.add('hidden')" class="kl-button rounded-full text-kl-ink-muted hover:bg-kl-surface-muted text-2xl" type="button" aria-label="{{ __('cdw.close') }}">&times;</button>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-kl-danger-container border border-kl-border text-sm text-kl-on-danger-container">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" id="editActivityForm" class="space-y-4">
            @csrf @method('PUT')
            <input type="hidden" name="_activity_id" id="editActivityId">
            <div>
                <label class="block text-sm font-medium text-kl-ink mb-2">{{ __('teacher.title') }}</label>
                <input aria-label="{{ __('teacher.title') }}" type="text" name="title" id="editTitle" required maxlength="255" class="kl-control">
            </div>
            <div>
                <label class="block text-sm font-medium text-kl-ink mb-2">{{ __('teacher.type') }}</label>
                <select aria-label="{{ __('teacher.type') }}" name="type" id="editType" required class="kl-control">
                    @foreach(\App\Modules\Activities\ActivityType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.field name="scheduled_on" id="editDate" type="date" :label="__('records.date')" :min="$minimumDate" required />
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-kl-ink mb-2">{{ __('teacher.start_time') }}</label>
                    <input aria-label="{{ __('teacher.start_time') }}" type="time" name="start_time" id="editStart" required class="kl-control">
                </div>
                <div>
                    <label class="block text-sm font-medium text-kl-ink mb-2">{{ __('teacher.end_time') }}</label>
                    <input aria-label="{{ __('teacher.end_time') }}" type="time" name="end_time" id="editEnd" required class="kl-control">
                </div>
            </div>
            @include('teacher.partials.activity-target', ['prefix' => 'edit'])
            <div class="flex justify-end gap-3 pt-4">
                <button type="button" onclick="this.closest('#editActivityModal').classList.add('hidden')" class="kl-button px-6 py-2.5 border border-kl-border-soft rounded-full text-kl-ink hover:bg-kl-surface-muted transition">{{ __('teacher.cancel') }}</button>
                <button type="submit" class="kl-button px-6 py-2.5 bg-kl-primary text-kl-on-primary rounded-full hover:bg-kl-info transition font-medium">{{ __('teacher.save_changes') }}</button>
            </div>
        </form>
    </div>
</div>
@include('teacher.partials.activity-student-picker')
@endsection

@push('scripts')
<script>
window.activityCalendar = function (days, weekStart, baseUrl, labels) {
    const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
    const start = parse(weekStart);
    return {
        open: false, hover: null, days: days, labels: labels,
        view: new Date(start.getFullYear(), start.getMonth(), 1),
        todayStr: iso(new Date()),
        get monthLabel() { return this.view.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }); },
        get cells() {
            const first = new Date(this.view.getFullYear(), this.view.getMonth(), 1);
            const offset = (first.getDay() + 6) % 7;            // Monday first
            const gridStart = new Date(first.getFullYear(), first.getMonth(), 1 - offset);
            const end = new Date(start.getFullYear(), start.getMonth(), start.getDate() + 6);
            const out = [];
            for (let i = 0; i < 42; i++) {
                const d = new Date(gridStart.getFullYear(), gridStart.getMonth(), gridStart.getDate() + i);
                out.push({
                    date: iso(d), day: d.getDate(), inMonth: d.getMonth() === this.view.getMonth(),
                    today: iso(d) === this.todayStr, inWeek: d >= start && d <= end,
                    weekStart: iso(d) === iso(start), weekEnd: iso(d) === iso(end),
                });
            }
            return out;
        },
        shift(n) { this.view = new Date(this.view.getFullYear(), this.view.getMonth() + n, 1); },
        describe(date) {
            const e = this.days[date];
            const label = parse(date).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' });
            if (!e) return label + ' · ' + this.labels.none;
            return label + ' · ' + e.total + ' ' + (e.total === 1 ? this.labels.one : this.labels.many) + ' (' + e.done + ' ' + this.labels.done + ')';
        },
        go(date) { window.location.href = baseUrl + '?week=' + date; },
    };
};

// Manages the activity's target selection and retrieves one page of children at a time.
window.activityTarget = (function () {
    const initialChildren = @json($pickerStudents);
    const endpoint = @json(route('teacher.records.children'));
    // Formats the learner's age below the name in the picker.
    const AGE_LABEL = age => age < 1 ? @json(__('cdw.below_one')) : age + ' ' + @json(__('teacher.yrs'));
    const byId = new Map(initialChildren.map(st => [st.id, st]));

    const modal = document.getElementById('studentPickerModal');
    const $ = id => document.getElementById(id);
    const list = $('pickerList'), search = $('pickerSearch');
    const fSection = $('pickerSection'), fAge = $('pickerAge');
    let rows = [], page = 1, pending, timer;
    let activeRoot = null;
    let working = new Set();

    const ON = ['bg-kl-primary', 'text-kl-on-primary', 'shadow-sm'];
    const OFF = ['text-kl-ink-muted', 'hover:bg-kl-surface'];

    // Reads the selection already recorded in the planner form.
    function idsOf(root) { return Array.from(root.querySelectorAll('[data-target-ids] input')).map(i => +i.value); }

    // Updates the visible targeting controls and selected learner chips.
    function renderRoot(root) {
        const mode = root.querySelector('[data-target-mode]').value;
        root.querySelectorAll('[data-mode-button]').forEach(btn => {
            const on = btn.dataset.modeButton === mode;
            ON.forEach(c => btn.classList.toggle(c, on));
            OFF.forEach(c => btn.classList.toggle(c, !on));
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        root.querySelector('[data-panel="section"]').hidden = mode !== 'section';
        root.querySelector('[data-panel="individual"]').hidden = mode !== 'individual';

        const ids = idsOf(root);
        root.querySelector('[data-target-count]').textContent = ids.length;
        const chips = root.querySelector('[data-target-chips]');
        chips.innerHTML = '';
        ids.forEach(id => {
            const st = byId.get(id); if (!st) return;
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1 pl-3 pr-1 py-1 rounded-full bg-kl-warning-container text-kl-on-warning-container text-xs font-semibold';
            chip.append(st.name);
            const x = document.createElement('button');
            x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', @json(__('cdw.picker_remove')) + ' ' + st.name);
            x.className = 'w-5 h-5 rounded-full hover:bg-kl-surface leading-none';
            x.addEventListener('click', () => { writeIds(root, idsOf(root).filter(i => i !== id)); });
            chip.append(x); chips.append(chip);
        });
    }

    function writeIds(root, ids) {
        const box = root.querySelector('[data-target-ids]');
        box.innerHTML = '';
        ids.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'target_student_ids[]'; input.value = id;
            box.append(input);
        });
        root.querySelector('[data-target-error]').hidden = true;
        renderRoot(root);
    }

    function setMode(root, mode) {
        root.querySelector('[data-target-mode]').value = mode;
        renderRoot(root);
    }

    // Restores the target type and selected children in a planner form.
    function set(root, mode, group, ids) {
        if (!root) return;
        const select = root.querySelector('[data-target-group]');
        if (group && !Array.from(select.options).some(o => o.value === group)) {
            select.add(new Option(group, group));
        }
        select.value = group || '';
        writeIds(root, (ids || []).map(Number));
        setMode(root, mode === 'individual' ? 'individual' : 'section');
    }

    // Retrieves one filtered page, discarding responses from superseded requests.
    async function loadPage(nextPage = 1) {
        pending?.abort();
        pending = new AbortController();
        const request = pending;
        const params = new URLSearchParams({ q: search.value.trim(), section: fSection.value, age_group: fAge.value, page: nextPage });
        try {
            const response = await fetch(endpoint + '?' + params, { signal: request.signal, headers: { Accept: 'application/json' } });
            if (!response.ok || pending !== request || !activeRoot) return;
            const data = await response.json();
            if (pending !== request || !activeRoot) return;
            rows = data.children;
            page = nextPage;
            rows.forEach(child => byId.set(child.id, child));
            $('pickerPrev').disabled = page === 1;
            $('pickerNext').disabled = !data.has_more;
            renderList();
        } catch (error) {
            if (error.name !== 'AbortError') console.error(error);
        }
    }

    // Renders the currently loaded page along with the retained selection.
    function renderList() {
        list.innerHTML = '';
        rows.forEach(s => {
            const li = document.createElement('li');
            const label = document.createElement('label');
            label.className = 'flex items-center gap-3 px-3 py-2.5 rounded-lg cursor-pointer hover:bg-kl-surface-muted';
            const box = document.createElement('input');
            box.type = 'checkbox'; box.value = s.id; box.checked = working.has(s.id);
            box.className = 'w-4 h-4 accent-kl-primary';
            box.addEventListener('change', () => { box.checked ? working.add(s.id) : working.delete(s.id); counts(); });
            const text = document.createElement('span');
            text.className = 'min-w-0 flex-1';
            const name = document.createElement('span');
            name.className = 'block text-sm font-semibold text-kl-ink truncate'; name.textContent = s.name;
            const meta = document.createElement('span');
            meta.className = 'block text-xs text-kl-ink-muted truncate';
            meta.textContent = [s.section, s.year, AGE_LABEL(s.age)].filter(Boolean).join(' · ');
            text.append(name, meta); label.append(box, text); li.append(label); list.append(li);
        });
        $('pickerEmpty').hidden = rows.length > 0;
        $('pickerShownCount').textContent = rows.length;
        counts();
    }

    function counts() { $('pickerSelectedCount').textContent = working.size; }

    // Opens the picker and fetches its first page.
    function openPicker(root) {
        activeRoot = root;
        working = new Set(idsOf(root));
        search.value = ''; fSection.value = ''; fAge.value = '';
        rows = [];
        renderList();
        loadPage();
        modal.classList.remove('hidden');
        setTimeout(() => search.focus(), 0);
    }

    // Closes the picker and cancels its pending search.
    function closePicker() { pending?.abort(); clearTimeout(timer); modal.classList.add('hidden'); activeRoot = null; }

    document.addEventListener('click', event => {
        const modeBtn = event.target.closest('[data-mode-button]');
        if (modeBtn) { setMode(modeBtn.closest('[data-activity-target]'), modeBtn.dataset.modeButton); return; }
        const open = event.target.closest('[data-open-picker]');
        if (open) openPicker(open.closest('[data-activity-target]'));
    });

    search.addEventListener('input', () => {
        pending?.abort();
        clearTimeout(timer);
        timer = setTimeout(() => loadPage(), 250);
    });
    [fSection, fAge].forEach(el => el.addEventListener('change', () => loadPage()));
    $('pickerPrev').addEventListener('click', () => loadPage(page - 1));
    $('pickerNext').addEventListener('click', () => loadPage(page + 1));
    $('pickerSelectShown').addEventListener('click', () => { rows.forEach(s => working.add(s.id)); renderList(); });
    $('pickerClear').addEventListener('click', () => { working.clear(); renderList(); });
    $('pickerDone').addEventListener('click', () => {
        if (activeRoot) writeIds(activeRoot, [...working]);
        closePicker();
    });
    modal.querySelectorAll('[data-picker-close]').forEach(b => b.addEventListener('click', closePicker));
    modal.addEventListener('click', e => { if (e.target === modal) closePicker(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) closePicker(); });

    // A form set to "individual" needs at least one student before it is sent.
    document.addEventListener('submit', event => {
        const root = event.target.querySelector && event.target.querySelector('[data-activity-target]');
        if (!root) return;
        if (root.querySelector('[data-target-mode]').value === 'individual' && idsOf(root).length === 0) {
            event.preventDefault();
            root.querySelector('[data-target-error]').hidden = false;
        }
    });

    document.querySelectorAll('[data-activity-target]').forEach(renderRoot);
    return { set, setMode };
})();

// Loads the selected activity into the edit form.
function openEditModal(button) {
    const card = button.closest('.activity-card');
    document.getElementById('editActivityForm').action = card.dataset.updateUrl;
    document.getElementById('editActivityId').value = card.dataset.id;
    document.getElementById('editTitle').value = card.dataset.title || '';
    document.getElementById('editType').value = card.dataset.type || 'Lesson';
    document.getElementById('editDate').value = card.dataset.date || '';
    document.getElementById('editStart').value = card.dataset.start || '';
    document.getElementById('editEnd').value = card.dataset.end || '';
    let ids = [];
    try { ids = JSON.parse(card.dataset.students || '[]'); } catch (e) {}
    activityTarget.set(document.querySelector('#editActivityModal [data-activity-target]'), card.dataset.mode || 'section', card.dataset.group || '', ids);
    document.getElementById('editActivityModal').classList.remove('hidden');
}

@if ($errors->any())
    @if (old('_activity_id'))
        // The edit form bounced: restore it instead of the create form.
        document.getElementById('editActivityForm').action = @json(route('teacher.activities.update', old('_activity_id')));
        document.getElementById('editActivityId').value = @json($oldActivityId);
        document.getElementById('editTitle').value = @json($oldActivityTitle);
        document.getElementById('editType').value = @json($oldActivityType);
        document.getElementById('editDate').value = @json($oldActivityDate);
        document.getElementById('editStart').value = @json($oldActivityStart);
        document.getElementById('editEnd').value = @json($oldActivityEnd);
        activityTarget.set(document.querySelector('#editActivityModal [data-activity-target]'), @json($oldTargetMode), @json($oldGroupName), @json($oldTargetStudentIds));
        document.getElementById('editActivityModal').classList.remove('hidden');
    @else
        activityTarget.set(document.querySelector('#addActivityModal [data-activity-target]'), @json($oldTargetMode), @json($oldGroupName), @json($oldTargetStudentIds));
        document.getElementById('addActivityModal').classList.remove('hidden');
    @endif
@endif
</script>
<script>
// Keep this account's Activity Planner lease alive while this page is open.
const activityLockHeartbeatUrl = @json(route('teacher.activities.lock.heartbeat'));
const activityLockCsrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
const sendActivityLockRequest = (url, keepalive = false) => fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    keepalive,
    headers: {
        'X-CSRF-TOKEN': activityLockCsrf,
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
    }
});
const activityLockTimer = window.setInterval(async () => {
    try {
        const response = await sendActivityLockRequest(activityLockHeartbeatUrl);
        if (response.status === 409) {
            window.clearInterval(activityLockTimer);
            window.location.href = @json(route('teacher.activities.index'));
        }
    } catch (error) {
        // A brief network interruption is handled by the server-side lease expiry.
    }
}, 30000);
window.addEventListener('pagehide', () => {
    // Do not release on pagehide: browsers fire it during refresh too.
    // The next authenticated page request releases the previous page lock;
    // abandoned tabs are recovered automatically when the lease expires.
    window.clearInterval(activityLockTimer);
});
</script>

@endpush
