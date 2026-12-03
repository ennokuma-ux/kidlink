@extends('layouts.parent')

@section('title', __('page.dashboard'))
@section('page-title', __('page.parent_dashboard'))

@section('content')
{{-- Charts size to the screen, not to the card's width: a full-width chart used to
     grow as tall as it was wide. Chart.js fills this box (maintainAspectRatio is off). --}}
<style>
    .chart-box { position: relative; width: 100%; height: clamp(190px, 30vh, 320px); }
    .chart-box--tall { height: clamp(230px, 38vh, 400px); }
</style>

@if(!isset($child) || !$child)
<div class="bg-[#fff9e6] border-l-4 border-[#ffd04a] p-6 rounded-lg mb-6">
    <p class="text-[#8a6500]">{{ __('dashboard.no_children') }}</p>
</div>
@else
@include('components.child_selector', ['children' => $children, 'child' => $child])

{{-- Child profile card --}}
<x-ui.card class="mb-6">
    <div class="flex items-center gap-6">
        <x-ui.avatar :student="$child" size="md" />
        <div>
            <h2 class="text-2xl font-bold text-kl-ink">
                <a class="kl-focus underline decoration-kl-accent underline-offset-4" href="{{ route('parent.children.show', $child) }}">{{ $child->name }}</a>
            </h2>
            <p class="text-gray-500">{{ __('dashboard.age') }} {{ $child->age }} | {{ __('dashboard.class_label') }} {{ $child->class_name ? $child->section_display : __('design.not_available') }} | {{ __('student.hand_label') }} {{ $child->handLabel() }}</p>
            @if($child->teacher)<p class="text-gray-500 text-sm">{{ __('dashboard.teacher_label') }} {{ $child->teacher->full_name ?? 'N/A' }}</p>@endif
            <p class="text-gray-500 text-sm">{{ __('dashboard.enrolled') }} {{ $child->enrolled_date?->format('M d, Y') ?? 'N/A' }}</p>
        </div>
    </div>
</x-ui.card>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-800">{{ __('analytics.analytics_title_for', ['name' => $child->first_name]) }}</h2>
        <p class="text-gray-500 text-sm">{{ __('analytics.analytics_subtitle') }}</p>
    </div>
</div>

{{-- Headline stats: overall average, attendance, domain mastery and engagement --}}
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-[#1982c4]">
        <p class="text-gray-500 text-xs font-semibold uppercase">{{ __('analytics.stat_overall_average') }}</p>
        <p class="text-2xl font-bold text-gray-800 mt-1">{{ round($overallAvg) }}%</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-[#8ac926]">
        <p class="text-gray-500 text-xs font-semibold uppercase">{{ __('analytics.stat_attendance_rate') }}</p>
        <p class="text-2xl font-bold text-[#6fa51c] mt-1">{{ $attendanceRate }}%</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-[#6a4c93]">
        <p class="text-gray-500 text-xs font-semibold uppercase">{{ __('expert.standard_score') }}</p>
        <p class="text-2xl font-bold text-[#583d7c] mt-1">{{ $standardScore ?? __('analytics.not_started') }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-orange-500">
        <p class="text-gray-500 text-xs font-semibold uppercase">{{ __('analytics.stat_activities_scored') }}</p>
        <p class="text-2xl font-bold text-gray-800 mt-1">{{ $scoredActivities }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-[#ff595e]">
        <p class="text-gray-500 text-xs font-semibold uppercase">{{ __('dashboard.absences') }}</p>
        <p class="text-2xl font-bold text-[#e8454a] mt-1">{{ $absentCount }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5 border-l-4 border-[#ffca3a]">
        <p class="text-gray-500 text-xs font-semibold uppercase">{{ __('dashboard.late') }}</p>
        <p class="text-2xl font-bold text-[#e6b020] mt-1">{{ $lateCount }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-1">{{ __('analytics.score_trend') }}</h3>
        <p class="text-xs text-gray-500 mb-4">{{ __('analytics.recorded_days', ['count' => $scoreTrend->count()]) }}</p>
        @if($scoreTrend->count())
        <div class="chart-box"><canvas id="scoreTrendChart" aria-describedby="scoreTrendChart-note"></canvas></div>
        <x-ui.chart-note id="scoreTrendChart-note" :text="$narration['score'] ?? null" />
        @else
        <div class="h-[220px] flex items-center justify-center text-sm text-gray-500 bg-gray-50 rounded-lg">{{ __('analytics.no_game_scores') }}</div>
        @endif
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-3">{{ __('expert.scaled_bands') }}</h3>
        <div class="chart-box"><canvas id="eccdScaledBandChart" aria-describedby="eccdScaledBandChart-note" role="img" aria-label="{{ __('expert.scaled_bands') }}"></canvas></div>
        <x-ui.chart-note id="eccdScaledBandChart-note" :text="$narration['scaled'] ?? null" />
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-3">{{ __('expert.standard_bands') }}</h3>
        <div class="chart-box"><canvas id="eccdStandardBandChart" aria-describedby="eccdStandardBandChart-note" role="img" aria-label="{{ __('expert.standard_bands') }}"></canvas></div>
        <x-ui.chart-note id="eccdStandardBandChart-note" :text="$narration['standard'] ?? null" />
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-1">{{ __('analytics.area_performance') }}</h3>
        <p class="text-xs text-gray-500 mb-4">{{ __('analytics.area_subtitle') }}</p>
        @if($areaScores->count())
        <div class="chart-box"><canvas id="areaPerformanceChart" aria-describedby="areaPerformanceChart-note"></canvas></div>
        <x-ui.chart-note id="areaPerformanceChart-note" :text="$narration['areas'] ?? null" />
        @else
        <div class="h-[240px] flex items-center justify-center text-sm text-gray-500 bg-gray-50 rounded-lg">{{ __('analytics.no_activity_scores') }}</div>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-1">{{ __('analytics.game_performance') }}</h3>
        <p class="text-xs text-gray-500 mb-4">{{ __('analytics.sessions_played', ['count' => $totalPlays]) }}</p>
        @if($gamePerformance->count())
        <div class="chart-box"><canvas id="gamePerformanceChart" aria-describedby="gamePerformanceChart-note"></canvas></div>
        <x-ui.chart-note id="gamePerformanceChart-note" :text="$narration['games'] ?? null" />
        @else
        <div class="h-[240px] flex items-center justify-center text-sm text-gray-500 bg-gray-50 rounded-lg">{{ __('analytics.no_games_played') }}</div>
        @endif
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-800 mb-1">{{ __('analytics.attendance_trend') }}</h3>
        <p class="text-xs text-gray-500 mb-4">{{ __('analytics.last_8_weeks') }}</p>
        @if($attendanceTrend->count())
        <div class="chart-box"><canvas id="attendanceTrendChart" aria-describedby="attendanceTrendChart-note"></canvas></div>
        <x-ui.chart-note id="attendanceTrendChart-note" :text="$narration['attendance'] ?? null" />
        <x-attendance.legend class="mt-3" />
        @else
        <div class="h-[240px] flex items-center justify-center text-sm text-gray-500 bg-gray-50 rounded-lg">{{ __('analytics.no_attendance_recent') }}</div>
        @endif
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">{{ __('analytics.insights') }}</h3>
    @if(count($insights))
    <ul class="space-y-3">
        @foreach($insights as $insight)
        <li class="flex items-start gap-3 text-sm text-gray-600">
            <span class="mt-0.5 w-2 h-2 rounded-full bg-[#1982c4] flex-shrink-0"></span>
            <span>{{ $insight }}</span>
        </li>
        @endforeach
    </ul>
    @else
    <p class="text-gray-500 text-sm">{{ __('analytics.no_data_recorded') }}</p>
    @endif
</div>
@endif
@endsection

@push('scripts')
@if($child)
<script src="{{ \App\Support\Asset::v('js/chart.umd.min.js') }}"></script>
<script data-page-script>
Chart.defaults.maintainAspectRatio = false;
const scoreTrend = {!! json_encode($scoreTrend) !!};
const areaScores = {!! json_encode($areaScores) !!};
const gamePerformance = {!! json_encode($gamePerformance) !!};
@php($gameNames = array_column(\App\Games\GameCatalog::all(), 'name', 'slug'))
const gameNames = @json($gameNames);
const attendanceTrend = {!! json_encode($attendanceTrend) !!};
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
                borderColor: '#1982c4',
                tension: 0.3,
                fill: true,
                backgroundColor: 'rgba(59,130,246,0.1)'
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 100 } } }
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
                backgroundColor: '#1982c4',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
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
                { label: L.avg_score_pct, data: gamePerformance.map(g => Math.round(Number(g.avg_pct) || 0)), backgroundColor: '#1982c4', borderRadius: 4 },
                { label: L.sessions, data: gamePerformance.map(g => Number(g.plays)), backgroundColor: '#b3d6ee', borderRadius: 4 }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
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
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } } }
    });
}
</script>
@endif
@endpush
