@extends('layouts.parent')

@section('title', __('page.dashboard'))
@section('page-title', __('page.parent_dashboard'))

@if($child)
    @section('page-subtitle', implode(' · ', array_filter([$child->name, $child->section_display, today()->translatedFormat('M j, Y')])))
    @section('page-status')
        <x-parent.attendance-status :status="$register['status']" data-today-attendance />
    @endsection
@endif

@section('content')
<div class="space-y-6">
    @if(!$child)
        <x-ui.card><x-ui.empty-state :message="__('dashboard.no_children')" /></x-ui.card>
    @else
        <x-parent.child-switcher :children="$children" :child="$child" :search="$childSearch" />
        @php($cdw = $child->currentEnrollment?->section?->teacher ?? $child->teacher)
        <x-parent.banner :title="$child->name" variant="warning">
            <x-slot:avatar>
                @if($child->photo_path && $child->photo_consent_at)
                    <x-ui.avatar :student="$child" size="md" />
                @else
                    <x-ui.avatar :initials="mb_strtoupper(mb_substr($child->first_name, 0, 1).mb_substr($child->last_name, 0, 1))" size="md" />
                @endif
            </x-slot:avatar>
            <x-slot:status><x-parent.attendance-status :status="$register['status']" /></x-slot:status>
            <x-slot:action><x-ui.button variant="secondary" :href="route('parent.children.show', $child)">{{ __('parent_ui.view_child_profile') }}</x-ui.button></x-slot:action>
            {{ implode(' · ', array_filter([
                $child->date_of_birth ? trans_choice('profiling.age_years', $child->age) : null,
                $child->section_display,
                $cdw ? __('parent_ui.cdw_name', ['name' => $cdw->full_name]) : null,
            ])) }}
            <p class="mt-1 text-sm">{{ __('student.hand_label') }} {{ $child->handLabel() }}</p>
        </x-parent.banner>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-ui.stat :title="__('parent_ui.monthly_attendance')" :subtitle="today()->translatedFormat('F Y')"
                :value="($register['present'] + $register['late']).' / '.$register['total']" icon="calendar" variant="success" mono data-month-attendance />
            <x-ui.stat :title="__('parent_ui.eccd_result')" :value="$assessment['band']?->label ?? __('parent_ui.not_assessed')"
                :subtitle="$assessment ? trans_choice('parent_ui.assessed_domains', $assessment['domains']->whereNotNull('score')->count()) : null"
                icon="trophy" variant="violet" data-eccd-summary />
            <x-ui.stat :title="__('parent_ui.latest_game')" :subtitle="$latestGame['game'] ?? null"
                :value="$latestGame ? $latestGame['accuracy'].'%' : __('parent_ui.no_game_result')"
                :detail="$latestGame ? __('parent_ui.level_label', ['n' => $latestGame['level']]) : null" icon="game-controller" data-game-summary />
        </div>

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
            <div class="space-y-6">
                <x-ui.card :title="__('parent_ui.developmental_milestones')" class="space-y-4">
                    @forelse($assessment['domains'] ?? [] as $domain)
                        @if($domain['score'] !== null)
                            <x-ui.progress :label="$domain['name']" :value="$domain['score']" :max="$assessment['maximum']"
                                :color="config('kidlink.parent.domain_progress_colors.'.$domain['tint'])"
                                :value-label="$domain['band'] ?? __('eccd_checklist.no_interpretation')" />
                        @else
                            <div class="flex flex-wrap justify-between gap-2 text-sm">
                                <span class="font-semibold">{{ $domain['name'] }}</span>
                                <x-ui.badge>{{ __('eccd_checklist.no_official_score') }}</x-ui.badge>
                            </div>
                        @endif
                    @empty
                        <x-ui.empty-state :message="__('eccd_checklist.no_finalized')" />
                    @endforelse
                </x-ui.card>

                <x-ui.card :title="__('parent_ui.recent_attendance')">
                    <x-slot:actions>
                        <x-ui.button size="sm" variant="ghost" :href="route('parent.attendance.index', ['child_id' => $child->id])">{{ __('parent_ui.attendance_title') }}</x-ui.button>
                    </x-slot:actions>
                    @include('parent.partials.attendance-table', ['records' => $register['recent'], 'showArrival' => $register['recent']->pluck('arrival_time')->filter()->isNotEmpty(), 'caption' => __('parent_ui.recent_attendance')])
                </x-ui.card>
            </div>

            <x-ui.card :title="__('announcements.announcements')">
                <x-slot:actions>
                    @if($unreadCount > 0)
                        <x-ui.badge variant="danger">{{ __('parent_ui.unread_count', ['count' => $unreadCount]) }}</x-ui.badge>
                    @endif
                </x-slot:actions>
                <ul class="divide-y divide-kl-border-soft">
                    @forelse($announcements as $announcement)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <a class="kl-focus font-semibold hover:underline" href="{{ route('announcements.show', $announcement) }}">{{ $announcement->title }}</a>
                                <time class="font-mono text-sm text-kl-ink-muted" datetime="{{ $announcement->created_at->toDateString() }}">{{ $announcement->created_at->translatedFormat('M j') }}</time>
                            </div>
                            <p class="mt-1 line-clamp-2 break-words text-sm text-kl-ink-muted">{{ $announcement->body }}</p>
                        </li>
                    @empty
                        <li><x-ui.empty-state :message="__('announcements.no_announcements_yet')" /></li>
                    @endforelse
                </ul>
            </x-ui.card>
        </div>

        @include('parent.partials.analytics')
    @endif
</div>
@endsection

@push('scripts')
@if($child)
<script src="{{ \App\Support\Asset::v('js/chart.umd.min.js') }}"></script>
<script data-page-script>
const theme = getComputedStyle(document.documentElement);
// Converts the shared RGB theme token into a color for Chart.js.
const chartColor = (token, opacity = 1) => `rgb(${theme.getPropertyValue('--kl-' + token).trim()} / ${opacity})`;
const scoreTrend = @js($scoreTrend);
const areaScores = @js($areaScores);
const gamePerformance = @js($gamePerformance);
@php($gameNames = array_column(\App\Games\GameCatalog::all(), 'name', 'slug'))
const gameNames = @json($gameNames);
const attendanceTrend = @js($attendanceTrend);
// Checks whether an analytics chart is available on this page.
const has = id => !!document.getElementById(id);

const L = {
    'score': @json(__('analytics.chart_score')),
    'average': @json(__('analytics.chart_average')),
    'avg_score_pct': @json(__('analytics.chart_avg_score_pct')),
    'sessions': @json(__('analytics.chart_sessions')),
    'achieved': @json(__('analytics.status_achieved')),
    'in_progress': @json(__('analytics.status_in_progress')),
    'not_yet': @json(__('analytics.status_not_yet')),
};

if (has('scoreTrendChart')) {
    new Chart(document.getElementById('scoreTrendChart'), {
        type: 'line',
        data: {
            labels: scoreTrend.map(r => new Date(r.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })),
            datasets: [{
                label: L.score,
                data: scoreTrend.map(r => Math.round(Number(r.avg_score))),
                borderColor: chartColor('brand-blue'),
                tension: 0.3,
                fill: true,
                backgroundColor: chartColor('brand-blue', 0.12)
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 100 } } }
    });
}

@include('eccd.partials.analytics-band-charts', ['eccdBands' => $eccdBands])

if (has('areaPerformanceChart')) {
    new Chart(document.getElementById('areaPerformanceChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(areaScores),
            datasets: [{
                label: L.average,
                data: Object.values(areaScores).map(v => Math.round(Number(v))),
                backgroundColor: chartColor('brand-blue'),
                borderRadius: 4
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: { x: { min: 0, max: 100 } }
        }
    });
}

if (has('gamePerformanceChart') && gamePerformance.length) {
    new Chart(document.getElementById('gamePerformanceChart'), {
        type: 'bar',
        data: {
            // Uses the localized catalogue label for each scored game.
            labels: gamePerformance.map(game => gameNames[game.game_type] ?? game.game_type),
            datasets: [
                { label: L.avg_score_pct, data: gamePerformance.map(g => Math.round(Number(g.avg_pct) || 0)), backgroundColor: chartColor('brand-blue'), borderRadius: 4 },
                { label: L.sessions, data: gamePerformance.map(g => Number(g.plays)), backgroundColor: chartColor('brand-blue', 0.35), borderRadius: 4 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
    });
}

@include('components.attendance.chart-colors')
if (has('attendanceTrendChart') && attendanceTrend.length) {
    new Chart(document.getElementById('attendanceTrendChart'), {
        type: 'bar',
        data: {
            labels: attendanceTrend.map(r => new Date(r.week).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })),
            datasets: Object.entries(attendanceStatuses).map(
                // Uses the same labels and colors as the attendance calendar.
                ([key, status]) => ({
                    label: status.label,
                    data: attendanceTrend.map(row => Number(row[key])),
                    backgroundColor: attendanceColor(status.token),
                    borderRadius: 4
                })
            )
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } } }
    });
}
</script>
@endif
@endpush
