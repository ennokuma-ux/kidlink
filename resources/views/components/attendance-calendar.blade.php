@props(['days', 'date', 'baseUrl', 'search' => '', 'section' => '', 'year' => ''])

@php
    $labels = [
        'present' => __('attendance.marks.Present'), 'late' => __('attendance.marks.Late'),
        'absent' => __('attendance.marks.Absent'), 'excused' => __('attendance.marks.Excused'),
        'none' => __('teacher.calendar_no_register'), 'today' => __('teacher.calendar_today'),
    ];
    $extra = array_filter(['search' => $search, 'section' => $section, 'year' => $year],
        // Retains only the selected calendar filters.
        fn (mixed $value): bool => $value !== '' && $value !== null);
@endphp

<div class="bg-kl-surface rounded-xl shadow-sm p-4 mt-6 w-full"
     x-data="attendanceCalendar(@js($days), @js($date), @js($baseUrl), @js($extra), @js($labels))">
    <div class="flex items-center justify-between gap-2 mb-3">
        <div>
            <h3 class="text-sm font-semibold text-kl-ink">{{ __('teacher.calendar_attendance_title') }}</h3>
            <p class="text-xs text-kl-ink-muted hidden sm:block">{{ __('teacher.calendar_attendance_hint') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="shift(-1)" class="w-7 h-7 rounded-lg border border-kl-border-soft hover:bg-kl-surface-muted text-kl-ink" aria-label="{{ __('cdw.previous_month') }}">&lsaquo;</button>
            <span class="min-w-[7rem] text-center text-sm font-semibold text-kl-ink" x-text="monthLabel"></span>
            <button type="button" @click="shift(1)" class="w-7 h-7 rounded-lg border border-kl-border-soft hover:bg-kl-surface-muted text-kl-ink" aria-label="{{ __('cdw.next_month') }}">&rsaquo;</button>
            <button type="button" @click="jump(todayStr)" class="ml-1 px-2 h-7 rounded-lg border border-kl-border-soft text-xs font-medium text-kl-primary hover:bg-kl-surface-muted" x-text="labels.today"></button>
        </div>
    </div>

    <div class="grid grid-cols-7 text-center text-xs font-semibold uppercase text-kl-ink-muted mb-1">
        <template x-for="d in ['Mon','Tue','Wed','Thu','Fri','Sat','Sun']" :key="d"><span x-text="d"></span></template>
    </div>
    <div class="grid grid-cols-7 gap-1">
        <template x-for="cell in cells" :key="cell.date">
            <button type="button" @click="go(cell.date)" @mouseenter="hover = cell.date; prefetch(cell.date)" @mouseleave="hover = null" :title="describe(cell.date)"
                    class="relative h-10 md:h-14 rounded-md border text-sm transition flex flex-col items-center justify-start pt-0.5"
                    :class="{
                        'border-kl-accent bg-kl-accent/10 font-bold': cell.selected,
                        'border-transparent hover:bg-kl-surface-muted': !cell.selected,
                        'text-kl-ink-muted': !cell.inMonth,
                        'text-kl-ink': cell.inMonth && !cell.weekend,
                        'text-kl-ink-muted': cell.inMonth && cell.weekend
                    }">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full" :class="cell.today ? 'ring-2 ring-kl-primary font-bold' : ''" x-text="cell.day"></span>
                <span x-show="days[cell.date]" class="mt-0.5 flex flex-wrap items-center justify-center gap-1">
                    @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status)
                        <span x-show="(days[cell.date]?.[@js(strtolower($status->value))] ?? 0) > 0"
                            class="{{ $status->appearance() }} inline-flex rounded p-0.5">
                            <x-icon :name="$status->icon()" class="size-3" />
                        </span>
                    @endforeach
                    <span class="hidden md:inline text-xs text-kl-ink-muted" x-text="rateText(cell.date)"></span>
                </span>
            </button>
        </template>
    </div>

    <div class="mt-3 pt-2 border-t border-kl-border-soft flex flex-wrap items-center justify-between gap-2 text-xs text-kl-ink-muted">
        <x-attendance.legend />
        <span class="min-h-[1rem] font-medium text-kl-ink" x-text="hover ? describe(hover) : ''"></span>
    </div>
</div>

<script>
if (typeof window.attendanceCalendar !== 'function') {
window.attendanceCalendar = function (days, selected, baseUrl, extra, labels) {
    const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
    const sel = parse(selected);
    const rate = e => { const t = e.present + e.late + e.absent
                + ' · ' + this.labels.excused + ' ' + (e.excused ?? 0); return t ? Math.round(((e.present + e.late) / t) * 100) : null; };
    return {
        days: days, labels: labels, hover: null, prefetched: new Set(),
        view: new Date(sel.getFullYear(), sel.getMonth(), 1),
        todayStr: iso(new Date()),
        get monthLabel() { return this.view.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }); },
        get cells() {
            const first = new Date(this.view.getFullYear(), this.view.getMonth(), 1);
            const offset = (first.getDay() + 6) % 7;
            const out = [];
            for (let i = 0; i < 42; i++) {
                const d = new Date(first.getFullYear(), first.getMonth(), 1 - offset + i);
                out.push({ date: iso(d), day: d.getDate(), inMonth: d.getMonth() === this.view.getMonth(),
                           today: iso(d) === this.todayStr, selected: iso(d) === selected,
                           weekend: d.getDay() === 0 || d.getDay() === 6 });
            }
            return out;
        },
        shift(n) { this.view = new Date(this.view.getFullYear(), this.view.getMonth() + n, 1); },
        rateText(date) { const e = this.days[date]; const r = e ? rate(e) : null; return r === null ? '' : r + '%'; },
        // Names every recorded status in the tooltip and calendar summary.
        describe(date) {
            const label = parse(date).toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' });
            const e = this.days[date];
            if (!e) return label + ' · ' + this.labels.none;
            return label + ' · ' + this.labels.present + ' ' + e.present + ' · ' + this.labels.late + ' ' + e.late + ' · ' + this.labels.absent + ' ' + e.absent
                + ' · ' + this.labels.excused + ' ' + (e.excused ?? 0);
        },
        prefetch(date) {
            if (this.prefetched.has(date) || date === selected) return;
            this.prefetched.add(date);
            const params = new URLSearchParams(Object.assign({}, extra, { date: date }));
            const link = document.createElement('link');
            link.rel = 'prefetch';
            link.href = baseUrl + '?' + params.toString();
            document.head.appendChild(link);
        },
        go(date) {
            const params = new URLSearchParams(Object.assign({}, extra, { date: date }));
            const url = baseUrl + '?' + params.toString();
            if (typeof window.ajaxFilterNavigate === 'function') {
                window.ajaxFilterNavigate(url);
            } else {
                window.location.href = url;
            }
        },
        jump(date) { this.view = new Date(parse(date).getFullYear(), parse(date).getMonth(), 1); this.go(date); },
    };
};
}
</script>
