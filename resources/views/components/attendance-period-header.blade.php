@props(['period', 'keep' => []])

@php
    $mode = $period['mode'];
    $baseUrl = url()->current();
    $link = fn (array $extra) => $baseUrl.'?'.http_build_query(array_merge($keep, $extra));
    $title = ($mode === 'week' && $period['isCurrent'])
        ? __('analytics.this_week_title')
        : ($mode === 'week' ? __('analytics.period_week_of', ['range' => $period['label']]) : $period['label']);
@endphp

<div class="mb-4" data-ajax-filter-scope
     x-data="attendancePeriodPicker(@js($period['anchor']), @js($mode), @js($baseUrl), @js($keep), @js(['today' => __('analytics.period_today'), 'viewMonth' => __('analytics.period_view_month')]))"
     @click.outside="open = false" @keydown.escape.window="if (open) { open = false; await $nextTick(); $refs.periodTrigger.focus(); }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-kl-ink truncate">{{ $title }}</h3>
            <p class="text-xs text-kl-ink-muted">{{ $mode === 'week' ? $period['label'] : __('analytics.this_week_subtitle') }}</p>
        </div>

        <div class="relative flex max-w-full flex-wrap items-center gap-2">
            {{-- Week / month --}}
            <div class="inline-flex rounded-lg border border-kl-border-soft overflow-hidden text-sm font-medium">
                <a href="{{ $link(['att_mode' => 'week', 'att_date' => $period['anchor']]) }}"
                   class="kl-touch kl-focus inline-flex items-center px-3 py-1.5 {{ $mode === 'week' ? 'bg-kl-ink text-kl-on-primary' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">{{ __('analytics.period_week') }}</a>
                <a href="{{ $link(['att_mode' => 'month', 'att_date' => $period['anchor']]) }}"
                   class="kl-touch kl-focus inline-flex items-center px-3 py-1.5 {{ $mode === 'month' ? 'bg-kl-ink text-kl-on-primary' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">{{ __('analytics.period_month') }}</a>
            </div>

            {{-- Step back / forward --}}
            <a href="{{ $link(['att_mode' => $mode, 'att_date' => $period['prev']]) }}" title="{{ __('analytics.period_prev') }}" aria-label="{{ __('analytics.period_prev') }}"
               class="kl-touch kl-focus inline-flex items-center justify-center rounded-full border border-kl-border-soft text-kl-ink hover:bg-kl-surface-muted">&lsaquo;</a>
            <a href="{{ $link(['att_mode' => $mode, 'att_date' => $period['next']]) }}" title="{{ __('analytics.period_next') }}" aria-label="{{ __('analytics.period_next') }}"
               class="kl-touch kl-focus inline-flex items-center justify-center rounded-full border border-kl-border-soft text-kl-ink hover:bg-kl-surface-muted">&rsaquo;</a>

            {{-- Calendar pop-up --}}
            <button type="button" x-ref="periodTrigger" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="dialog" aria-label="{{ __('analytics.period_pick') }}" title="{{ __('analytics.period_pick') }}"
                    class="inline-flex items-center gap-2 px-3 h-8 rounded-lg border border-kl-border-soft text-sm font-medium text-kl-ink hover:border-kl-primary hover:bg-kl-surface-muted">
                <svg class="w-4 h-4 text-kl-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3M4 11h16M5 21h14a1 1 0 001-1V7a1 1 0 00-1-1H5a1 1 0 00-1 1v13a1 1 0 001 1z"/></svg>
                <span class="hidden sm:inline">{{ __('analytics.period_pick') }}</span>
            </button>

            <div x-show="open" x-cloak style="display:none;" role="dialog" aria-label="{{ __('analytics.period_pick') }}" data-kl-focus-trap
                 class="fixed inset-x-2 bottom-2 z-40 max-h-[calc(100dvh-1rem)] overflow-auto rounded-2xl border border-kl-border-soft bg-kl-surface p-2 shadow-xl sm:absolute sm:inset-x-auto sm:bottom-auto sm:right-0 sm:top-full sm:mt-2 sm:w-80 sm:p-4">
                <div class="flex items-center justify-between mb-2">
                    <button type="button" @click="shift(-1)" class="w-8 h-8 rounded-lg hover:bg-kl-surface-muted text-kl-ink" aria-label="{{ __('cdw.previous_month') }}">&lsaquo;</button>
                    <span class="font-semibold text-sm text-kl-ink" x-text="monthLabel"></span>
                    <button type="button" @click="shift(1)" class="w-8 h-8 rounded-lg hover:bg-kl-surface-muted text-kl-ink" aria-label="{{ __('cdw.next_month') }}">&rsaquo;</button>
                </div>
                <div class="grid grid-cols-7 text-center text-xs font-semibold uppercase text-kl-ink-muted mb-1">
                    @foreach(range(0, 6) as $day)
                        <span>{{ now()->locale(app()->getLocale())->startOfWeek(\Carbon\CarbonInterface::MONDAY)->addDays($day)->isoFormat('ddd') }}</span>
                    @endforeach
                </div>
                <div class="grid grid-cols-7 gap-y-0.5">
                    <template x-for="cell in cells" :key="cell.date">
                        <a :href="href(cell.date)"
                           :aria-label="cell.date" class="kl-focus inline-flex min-h-12 items-center justify-center font-mono text-xs transition hover:bg-kl-info-container sm:min-h-8"
                           :class="{
                               'text-kl-ink-muted': !cell.inMonth, 'text-kl-ink': cell.inMonth,
                               'bg-kl-info-container': cell.selected, 'rounded-l-lg': cell.first, 'rounded-r-lg': cell.last
                           }">
                            <span class="w-6 h-6 inline-flex items-center justify-center rounded-full" :class="cell.today ? 'ring-2 ring-kl-primary font-bold' : ''" x-text="cell.day"></span>
                        </a>
                    </template>
                </div>
                <p class="mt-3 text-xs text-kl-ink-muted">{{ $mode === 'week' ? __('analytics.period_hint_week') : __('analytics.period_hint_month') }}</p>
                <div class="mt-2 pt-2 border-t border-kl-border-soft flex items-center justify-between text-xs">
                    <a :href="href(todayStr)" class="kl-touch inline-flex items-center font-medium text-kl-primary hover:text-kl-on-info-container" x-text="labels.today"></a>
                    <a x-show="mode === 'month'" :href="href(viewFirst)" class="kl-touch inline-flex items-center font-medium text-kl-primary hover:text-kl-on-info-container" x-text="labels.viewMonth.replace(':month', monthLabel)"></a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
if (typeof window.attendancePeriodPicker !== 'function') {
window.attendancePeriodPicker = function (anchor, mode, baseUrl, keep, labels) {
    const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
    const start = parse(anchor);
    const weekEnd = new Date(start.getFullYear(), start.getMonth(), start.getDate() + 6);
    return {
        open: false, mode: mode, labels: labels,
        view: new Date(start.getFullYear(), start.getMonth(), 1),
        todayStr: iso(new Date()),
        get viewFirst() { return iso(this.view); },
        get monthLabel() { return this.view.toLocaleDateString(undefined, { month: 'long', year: 'numeric' }); },
        get cells() {
            const first = new Date(this.view.getFullYear(), this.view.getMonth(), 1);
            const offset = (first.getDay() + 6) % 7;
            const out = [];
            for (let i = 0; i < 42; i++) {
                const d = new Date(first.getFullYear(), first.getMonth(), 1 - offset + i);
                const selected = mode === 'week'
                    ? d >= start && d <= weekEnd
                    : d.getFullYear() === start.getFullYear() && d.getMonth() === start.getMonth();
                out.push({
                    date: iso(d), day: d.getDate(), inMonth: d.getMonth() === this.view.getMonth(),
                    today: iso(d) === this.todayStr, selected: selected,
                    first: selected && (mode === 'week' ? iso(d) === iso(start) : d.getDate() === 1),
                    last: selected && (mode === 'week' ? iso(d) === iso(weekEnd) : new Date(d.getFullYear(), d.getMonth(), d.getDate() + 1).getDate() === 1),
                });
            }
            return out;
        },
        shift(n) { this.view = new Date(this.view.getFullYear(), this.view.getMonth() + n, 1); },
        href(date) {
            const params = new URLSearchParams(Object.assign({}, keep, { att_mode: mode, att_date: date }));
            return baseUrl + '?' + params.toString();
        },
    };
};
}
</script>
