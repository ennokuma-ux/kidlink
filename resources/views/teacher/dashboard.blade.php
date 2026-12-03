@extends('layouts.teacher')

@section('title', __('page.dashboard'))
@section('page-title', __('page.teacher_dashboard'))

@section('content')
{{-- Charts size to the screen, not to the card's width: a full-width chart used to
     grow as tall as it was wide. Chart.js fills this box (maintainAspectRatio is off). --}}
<style>
    /* Padding keeps axis labels and legends off the card edge; the cards sit a full gap apart. */
    .chart-box { position: relative; box-sizing: border-box; width: 100%; max-width: 100%; min-width: 0; overflow: hidden; padding: 0.5rem 0.5rem 0.75rem; height: clamp(210px, 32vh, 340px); }
    .chart-box > canvas { max-width: 100%; }
    .chart-box--tall { height: clamp(250px, 40vh, 420px); }
    /* A card that is reloading on its own (dash-partials.js) dims instead of blanking the page. */
    [data-partial].is-loading, [data-partial-body].is-loading { opacity: .55; pointer-events: none; transition: opacity .15s; }
</style>

@unless($scope === 'individual')
    @include('teacher.partials.headline-cards')
@endunless

@php $teacherScopeStudent = $selectedStudent; @endphp
<x-analytics-scope-bar route="teacher.dashboard" :scope="$scope" :section="$section" :student="$teacherScopeStudent"
                       :sort="$sort" :shown="count($students)" :total="$totalStudents" :legend="$sectionLegend" :placements="$sectionLabels" />

<x-records.legend :standard-bands="$eccdBands['standard']" />

{{-- Narrative summary, written from the live numbers --}}
<div class="bg-gradient-to-r from-[#fff0e6] to-[#fde8ef] border border-[#ffd9c2] rounded-xl p-5 mb-6">
    <h3 class="text-sm font-bold text-[#ff8555] uppercase tracking-wide mb-2">
        {{ $selectedStudent ? __('analytics.heading_student_summary') : __('analytics.heading_cohort_summary') }}
    </h3>
    <p class="text-[#5f6873] leading-relaxed">
        @if($selectedStudent)
            @if($summary['students'] > 0)
                @php
                    $studentAgeWord = trans_choice('analytics.year_word', $selectedStudent->age);
                    $studentGameWord = trans_choice('analytics.game_level_word', $summary['games_played']);
                @endphp
                {{ __('analytics.student_narr', [
                    'name' => $selectedStudent->name,
                    'section' => $selectedStudent->section_display,
                    'age' => $selectedStudent->age,
                    'ageword' => $studentAgeWord,
                    'games' => $summary['games_played'],
                    'gamelevels' => $studentGameWord,
                    'pct' => $summary['avg_game_pct'],
                    'points' => number_format($summary['points_awarded']),
                    'rate' => $summary['attendance_rate'],
                ]) }}
                @if($summary['absences'] > 0 && $summary['late_count'] > 0)
                    {{ __('analytics.attclause_both', [
                        'abs' => $summary['absences'],
                        'absencesword' => trans_choice('analytics.absence_word', $summary['absences']),
                        'late' => $summary['late_count'],
                        'arrivalsword' => trans_choice('analytics.arrival_word', $summary['late_count']),
                    ]) }}
                @elseif($summary['absences'] > 0)
                    {{ __('analytics.attclause_abs', [
                        'abs' => $summary['absences'],
                        'absencesword' => trans_choice('analytics.absence_word', $summary['absences']),
                    ]) }}
                @else
                    {{ __('analytics.attclause_none') }}
                @endif
            @else
                {{ __('analytics.no_records_yet') }}
            @endif
        @elseif($summary['students'] > 0)
            @php
                $cohortStudWord = trans_choice('analytics.student_word', $summary['students']);
                $cohortActWord = trans_choice('analytics.active_word', $summary['active_students']);
                $cohortGameWord = trans_choice('analytics.game_level_word', $summary['games_played']);
            @endphp
            {{ __('analytics.cohort_head', [
                'students' => $summary['students'],
                'studword' => $cohortStudWord,
                'active' => $summary['active_students'],
                'actword' => $cohortActWord,
                'games' => $summary['games_played'],
                'gamelevels' => $cohortGameWord,
                'pct' => $summary['avg_game_pct'],
                'rate' => $summary['attendance_rate'],
            ]) }}
            @if($summary['absences'] > 0 && $summary['late_count'] > 0)
                {{ __('analytics.attclause_both', [
                    'abs' => $summary['absences'],
                    'absencesword' => trans_choice('analytics.absence_word', $summary['absences']),
                    'late' => $summary['late_count'],
                    'arrivalsword' => trans_choice('analytics.arrival_word', $summary['late_count']),
                ]) }}
            @elseif($summary['absences'] > 0)
                {{ __('analytics.attclause_abs', [
                    'abs' => $summary['absences'],
                    'absencesword' => trans_choice('analytics.absence_word', $summary['absences']),
                ]) }}
            @else
                {{ __('analytics.attclause_none') }}
            @endif
        @else
            {{ __('analytics.no_students_yet') }}
        @endif
    </p>
</div>

{{-- Stated outright, above the stats: a missing record cannot be seen in an average --}}
<x-intervention-panel :recommendations="$recommendations" :missing-records="$missingRecords"
    :target="route('teacher.recommendations.index', $selectedStudent ? ['student' => $selectedStudent->id] : [])" />

{{-- Headline stats --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-[#1982c4]">
        <p class="text-[#5f6873] text-sm">{{ __('analytics.stat_active_students') }}</p>
        <p class="text-3xl font-bold text-[#182438]">{{ $summary['active_students'] }}</p>
        <p class="text-xs text-[#6b7280] mt-1">{{ __('analytics.stat_of_enrolled', ['count' => $summary['students']]) }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-[#8ac926]">
        <p class="text-[#5f6873] text-sm">{{ __('analytics.stat_avg_game_accuracy') }}</p>
        <p class="text-3xl font-bold text-[#182438]">{{ $summary['avg_game_pct'] }}%</p>
        <p class="text-xs text-[#6b7280] mt-1">{{ __('analytics.stat_levels_played', ['count' => $summary['games_played']]) }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-[#ff8555]">
        <p class="text-[#5f6873] text-sm">{{ __('analytics.stat_attendance_rate') }}</p>
        <p class="text-3xl font-bold text-[#182438]">{{ $summary['attendance_rate'] }}%</p>
        <p class="text-xs text-[#6b7280] mt-1">{{ __('analytics.stat_late_arrivals', ['count' => $summary['late_count']]) }}</p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4 border-l-4 border-[#ffca3a]">
        <p class="text-[#5f6873] text-sm">{{ __('analytics.stat_points_awarded') }}</p>
        <p class="text-3xl font-bold text-[#182438]">{{ number_format($summary['points_awarded']) }}</p>
        <p class="text-xs text-[#6b7280] mt-1">{{ __('analytics.stat_all_time') }}</p>
    </div>
</div>

{{-- Attendance --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-4">
        <h3 class="text-lg font-semibold text-[#182438] mb-1">{{ __('analytics.attendance_trend_title') }}</h3>
        <p class="text-xs text-[#6b7280] mb-4">{{ __('analytics.attendance_trend_subtitle') }}</p>
        <div class="chart-box"><canvas id="attendanceTrendChart" aria-describedby="attendanceTrendChart-note"></canvas></div>
        <x-ui.chart-note id="attendanceTrendChart-note" :text="$narration['attendance'] ?? null" />

        <div class="mt-5 pt-4 border-t border-kl-border/40">
            <div class="flex flex-wrap items-baseline justify-between gap-x-3 mb-2">
                <h4 class="text-sm font-semibold text-[#182438]">{{ __('expert.attendance_by_child') }}</h4>
                <span class="text-xs text-[#6b7280]">{{ __('expert.attendance_rate') }}</span>
            </div>
            @if($attendanceStudents->isNotEmpty())
                <ul class="divide-y divide-[#f1e7cc]">
                    @foreach($attendanceStudents as $att)
                        @php
                            $rate = $att['rate'];
                        @endphp
                        <li>
                            <div class="flex items-center gap-3 py-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-kl-ink truncate">{{ $att['name'] }}</p>
                                    @php
                                        $placement = $sectionLabels[$att['class_name']] ?? null;
                                    @endphp
                                    <x-records.label :token="$placement?->section_token ?? \App\Models\Student::sectionColorToken($att['class_name'])">
                                        {{ $placement?->section_display ?? \App\Models\Student::sectionLabel($att['class_name']) }}
                                    </x-records.label>
                                    <p class="text-xs text-[#6b7280]">
                                        @if($att['recorded'] > 0)
                                            {{ __('expert.attendance_counts', $att) }}
                                            @if(!empty($att['last_absent']))
                                                &middot; {{ __('expert.last_absent', ['date' => $att['last_absent']]) }}
                                            @endif
                                        @else
                                            {{ __('expert.missing_attendance') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="w-20 shrink-0 text-right">
                                    @if($rate !== null)
                                        <span class="text-sm font-bold text-kl-info">{{ $rate }}%</span>
                                        <div class="h-1.5 rounded-full bg-[#f4f2ec] mt-1" role="img" aria-label="{{ __('expert.attendance_value', ['rate' => $rate]) }}"><div class="h-1.5 rounded-full bg-kl-info" style="width: {{ $rate }}%"></div></div>
                                    @else
                                        <span class="text-xs text-[#6b7280]">&mdash;</span>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <x-school-year.pagination :paginator="$attendanceStudents" />
            @else
                <p class="text-sm text-[#6b7280] py-4 text-center">{{ __('expert.no_children') }}</p>
            @endif
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4">
        <x-attendance-period-header :period="$attendancePeriod" :keep="$attendanceKeep" />
        <div class="chart-box"><canvas id="weeklyBreakdownChart" aria-describedby="weeklyBreakdownChart-note"></canvas></div>
        <x-ui.chart-note id="weeklyBreakdownChart-note" :text="$narration['weekday'] ?? null" />
        <div class="mt-5 pt-4 border-t border-[#f1e7cc]">
            <x-week-attendance :days="$weeklyBreakdown" :unit="$attendancePeriod['mode'] === 'month' ? 'week' : 'day'" />
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h3 class="text-lg font-semibold text-kl-ink mb-3">{{ __('expert.scaled_bands') }}</h3>
        <div class="chart-box"><canvas id="eccdScaledBandChart" aria-describedby="eccdScaledBandChart-note" role="img" aria-label="{{ __('expert.scaled_bands') }}"></canvas></div>
        <x-ui.chart-note id="eccdScaledBandChart-note" :text="$narration['scaled'] ?? null" />
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h3 class="text-lg font-semibold text-kl-ink mb-3">{{ __('expert.standard_bands') }}</h3>
        <div class="chart-box"><canvas id="eccdStandardBandChart" aria-describedby="eccdStandardBandChart-note" role="img" aria-label="{{ __('expert.standard_bands') }}"></canvas></div>
        <x-ui.chart-note id="eccdStandardBandChart-note" :text="$narration['standard'] ?? null" />
    </div>
</div>
@unless($selectedStudent)
<div class="grid grid-cols-1 gap-5 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-4">
        <h3 class="text-lg font-semibold text-[#182438] mb-1">{{ __('analytics.age_dist_title') }}</h3>
        <p class="text-xs text-[#6b7280] mb-4">{{ __('analytics.age_dist_subtitle_cohort') }}</p>
        <div class="chart-box"><canvas id="ageDistChart" aria-describedby="ageDistChart-note"></canvas></div>
        <x-ui.chart-note id="ageDistChart-note" :text="$narration['age'] ?? null" />
    </div>
</div>
@endunless

{{-- Game performance --}}
<div class="bg-white rounded-xl shadow-sm p-4 mb-8">
    <h3 class="text-lg font-semibold text-[#182438] mb-1">{{ __('analytics.game_perf_breakdown') }}</h3>
    <p class="text-xs text-[#6b7280] mb-4">{{ __('analytics.gp_subtitle') }}</p>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[640px]">
            <thead class="bg-[#fffbf0]">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_game') }}</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_levels_played') }}</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_avg_accuracy') }}</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_highest_level') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_interpretation') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f1e7cc]">
                @forelse($gamePerformance as $game => $stats)
                <tr class="hover:bg-[#fffbf0] transition">
                    <td class="px-4 py-3 font-medium text-[#182438] capitalize">{{ $game }}</td>
                    @if($stats)
                        <td class="px-4 py-3 text-center text-[#5f6873]">{{ $stats['attempts'] }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="font-bold text-[#182438]">{{ $stats['avg_pct'] }}%</span>
                        </td>
                        <td class="px-4 py-3 text-center text-[#5f6873]">{{ $stats['best_level'] }}</td>
                        <td class="px-4 py-3 text-[#5f6873]">
                            {{ $stats['avg_pct'] >= 75 ? __('analytics.interp_confident') : ($stats['avg_pct'] >= 50 ? __('analytics.interp_progress') : __('analytics.interp_reteach')) }}
                        </td>
                    @else
                        <td class="px-4 py-3 text-center text-[#6b7280]">0</td>
                        <td class="px-4 py-3 text-center text-[#6b7280]">-</td>
                        <td class="px-4 py-3 text-center text-[#6b7280]">-</td>
                        <td class="px-4 py-3 text-[#6b7280]">{{ __('analytics.not_started') }}</td>
                    @endif
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-[#6b7280]">{{ __('analytics.no_game_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mb-6 rounded-xl bg-white p-4 shadow-sm">
        <h3 class="text-lg font-semibold text-[#182438] mb-1">{{ __('analytics.weekly_trend_title') }}</h3>
        <p class="text-xs text-[#6b7280] mb-4">{{ __('analytics.weekly_subtitle_long') }}</p>
        <div class="chart-box chart-box--tall"><canvas id="gamePlayTrendChart" aria-describedby="gamePlayTrendChart-note"></canvas></div>
        <x-ui.chart-note id="gamePlayTrendChart-note" :text="$narration['games'] ?? null" />
</div>

{{-- Category scores and filters for the currently displayed page. --}}
@if($scorePager->total() > 0 || $scoreSection !== '')
<div class="bg-white rounded-xl shadow-sm p-4 mb-8" data-partial="scores">
    @include('teacher.dashboard.partials.scores')
</div>
@endif

@unless($selectedStudent)
{{-- Who is exceeding / struggling, per topic --}}
<div class="bg-white rounded-xl shadow-sm p-4 mb-8">
    <h3 class="text-lg font-semibold text-[#182438] mb-1">{{ __('analytics.exceeding_struggling') }}</h3>
    <p class="text-xs text-[#6b7280] mb-4">
        {{ __('analytics.es_subtitle', [
            'exceeding' => config('kidlink.analytics.game_accuracy.exceeding'),
            'struggling' => config('kidlink.analytics.game_accuracy.struggling'),
        ]) }}
    </p>

    @php
        $standingVisible = fn (string $basis) => $topicType === 'all' || ($topicType === 'game' && $basis === 'Game') || ($topicType === 'eccd' && $basis === 'Domain');
        $standingShown = count(array_filter($topicStandings, fn ($row) => $standingVisible($row['basis'])));
    @endphp
    {{-- Every row is already on the page; this filter just shows and hides them in the browser,
         so changing it makes no request and recomputes nothing. --}}
    <div data-standings>
    <div class="mb-4 flex items-center gap-3">
        <label class="text-xs font-semibold text-[#5f6873]">Show
            <select data-standings-filter class="ml-2 rounded-lg border border-[#d8d2c5] px-3 py-2 text-sm">
                <option value="all" @selected($topicType === 'all')>Games and ECCD</option>
                <option value="game" @selected($topicType === 'game')>Games only</option>
                <option value="eccd" @selected($topicType === 'eccd')>{{ __('expert.category.eccd') }}</option>
            </select>
        </label>
    </div>
    @if(count($topicStandings))
    <div class="overflow-x-auto" data-standings-table @if($standingShown === 0) hidden @endif>
        <table class="w-full min-w-[780px]">
            <thead class="bg-[#fffbf0]">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_topic') }}</th>
                    <th class="px-3 py-3 text-left text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_type') }}</th>
                    <th class="px-3 py-3 text-center text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_learners') }}</th>
                    <th class="px-3 py-3 text-center text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_cohort_avg') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_exceeding') }}</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-[#182438] uppercase">{{ __('analytics.th_struggling') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#f1e7cc]">
                @foreach($topicStandings as $row)
                <tr class="hover:bg-[#fffbf0] transition align-top" data-basis="{{ $row['basis'] }}" @if(! $standingVisible($row['basis'])) hidden @endif>
                    <td class="px-4 py-3 font-medium text-[#182438] capitalize">{{ $row['topic'] }}</td>
                    <td class="px-3 py-3 text-sm text-[#5f6873]">{{ $row['basis'] }}</td>
                    <td class="px-3 py-3 text-sm text-center text-[#5f6873]">{{ $row['participants'] }}</td>
                    <td class="px-3 py-3 text-center">
                        <span class="text-sm font-semibold {{ $row['basis'] === 'Domain' ? 'text-kl-ink' : ($row['avg'] >= config('kidlink.analytics.game_accuracy.exceeding') ? 'text-[#8ac926]' : ($row['avg'] < config('kidlink.analytics.game_accuracy.struggling') ? 'text-[#ff595e]' : 'text-[#ffca3a]')) }}">
                            {{ $row['avg'] }}{{ $row['basis'] === 'Domain' ? '' : '%' }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        @if(count($row['exceeding']))
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($row['exceeding'] as $p)
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-[#ecf7d6] text-[#3f7d1a] px-2 py-0.5 rounded-full whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ \App\Models\Student::colorForSection($sectionByStudent[$p['id']] ?? null) }}"></span>
                                    {{ $p['name'] }} · {{ $p['pct'] }}%
                                </span>
                                @endforeach
                            </div>
                        @else
                            <span class="text-xs text-[#6b7280]">-</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if(count($row['struggling']))
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($row['struggling'] as $p)
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold bg-[#fde8ef] text-[#ff595e] px-2 py-0.5 rounded-full whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ \App\Models\Student::colorForSection($sectionByStudent[$p['id']] ?? null) }}"></span>
                                    {{ $p['name'] }} · {{ $p['pct'] }}%
                                </span>
                                @endforeach
                            </div>
                        @else
                            <span class="text-xs text-[#6b7280]">-</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
    <p data-standings-empty class="text-sm text-[#6b7280] py-8 text-center" @if($standingShown > 0) hidden @endif>{{ __('analytics.no_scores_recorded') }}</p>
    </div>
</div>
@endunless

{{-- Leaderboards: one ranking per game, ECCD domain and activity type --}}
@unless($selectedStudent)
    @include('teacher.analytics.partials.leaderboards')
    <x-ui.chart-note id="leaderboard-note" :text="$narration['top'] ?? null" />
@endunless

{{-- Level progression. Picking a student reloads only the table below (DashboardController::partial). --}}
<div class="bg-white rounded-xl shadow-sm p-4">
    <h3 class="text-lg font-semibold text-[#182438] mb-3">{{ __('analytics.level_progress_map') }}</h3>
    <form method="GET" action="{{ route('teacher.dashboard') }}" class="mb-4 flex flex-wrap items-end gap-3"
          data-partial-form data-no-loader data-partial-url="{{ route('teacher.dashboard.partial', 'levels') }}" data-partial-target="#levelProgressBody">
        {{-- Only used without JavaScript; with it the live URL is the source of truth. --}}
        @foreach(request()->except(['level_student','missing_page']) as $key => $value)
            @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
        @endforeach
        <x-records.child-picker name="level_student" :selected="$levelStudent" />
    </form>
    <div id="levelProgressBody" data-partial-body>
        @include('teacher.dashboard.partials.levels-body')
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ \App\Support\Asset::v('js/chart.umd.min.js') }}"></script>
<script src="{{ \App\Support\Asset::v('js/dash-partials.js') }}"></script>
<script data-page-script>
Chart.defaults.maintainAspectRatio = false;
const chartIfPresent = (id, config) => { const el = document.getElementById(id); if (el) new Chart(el, config); };
@include('components.attendance.chart-colors')
const attendanceRate = @json($attendanceRate);
const weeklyBreakdown = @json($weeklyBreakdown);
const ageDistribution = @json($ageDistribution);
const gamePlayTrend = @json($gamePlayTrend);
const gamePerformance = @json($gamePerformance);

const PALETTE = ['#ff8555', '#1982c4', '#8ac926', '#ff595e', '#ffca3a', '#e78cae', '#7c5cbf', '#16a085'];
const gridColor = 'rgba(24, 36, 56, 0.08)';

// Counts are charted as a share (%) of their total, so every axis tops out at 100
// and a chart can never grow past its box. Tooltips still show the real number.
const shareOf = values => {
    const total = values.reduce((sum, v) => sum + (+v || 0), 0);
    return values.map(v => total > 0 ? Math.round(((+v || 0) / total) * 1000) / 10 : 0);
};
const pctTicks = { callback: v => v + '%' };
const withCounts = counts => ({ callbacks: { label: ctx => ctx.dataset.label + ': ' + ctx.raw + '% (' + counts[ctx.datasetIndex][ctx.dataIndex] + ')' } });
Chart.defaults.layout.padding = { top: 8, right: 12, bottom: 8, left: 8 };
Chart.defaults.plugins.legend.labels.boxWidth = 12;
Chart.defaults.plugins.legend.labels.padding = 16;
if (Chart.defaults.scale && Chart.defaults.scale.ticks) { Chart.defaults.scale.ticks.padding = 6; }

const L = {
    'present_rate': @json(__('expert.attendance_rate')),
    'present': @json(__('analytics.chart_present')),
    'absent': @json(__('analytics.chart_absent')),
    'late': @json(__('analytics.chart_late')),
    'achieved': @json(__('analytics.chart_achieved')),
    'students': @json(__('analytics.chart_students')),
    'levels_played': @json(__('analytics.chart_levels_played')),
    'avg_accuracy': @json(__('analytics.chart_avg_accuracy')),
    'levels': @json(__('analytics.chart_levels')),
    'avg_score': @json(__('analytics.chart_avg_score')),
    'attempts': @json(__('analytics.chart_attempts')),
};

// Attendance rate trend
new Chart(document.getElementById('attendanceTrendChart'), {
    type: 'line',
    data: {
        labels: attendanceRate.map(r => r.month),
        datasets: [{
            label: L.present_rate,
            data: attendanceRate.map(r => r.rate),
            borderColor: '#ff8555',
            backgroundColor: 'rgba(255, 133, 85, 0.12)',
            fill: true,
            tension: 0.35,
            pointRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } },
        scales: {
            y: { min: 0, max: 100, ticks: { callback: v => v + '%' }, grid: { color: gridColor } },
            x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 0, minRotation: 0 } }
        }
    }
});

// Weekly breakdown: each day's present / absent / late as a share of that day
const dayTotals = weeklyBreakdown.map(r => (+r.present || 0) + (+r.absent || 0) + (+r.late || 0));
const dayShare = key => weeklyBreakdown.map((r, i) => dayTotals[i] ? Math.round(((+r[key] || 0) / dayTotals[i]) * 1000) / 10 : 0);
new Chart(document.getElementById('weeklyBreakdownChart'), {
    type: 'bar',
    data: {
        labels: weeklyBreakdown.map(r => r.day),
        datasets: [
            { label: L.present, data: dayShare('present'), backgroundColor: attendanceColor(attendanceStatuses.present.token), borderRadius: 4, maxBarThickness: 36 },
            { label: L.absent, data: dayShare('absent'), backgroundColor: attendanceColor(attendanceStatuses.absent.token), borderRadius: 4, maxBarThickness: 36 },
            { label: L.late, data: dayShare('late'), backgroundColor: attendanceColor(attendanceStatuses.late.token), borderRadius: 4, maxBarThickness: 36 }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { left: 12, right: 18, top: 10, bottom: 10 } },
        plugins: {
            legend: { position: 'bottom' },
            tooltip: withCounts([weeklyBreakdown.map(r => r.present), weeklyBreakdown.map(r => r.absent), weeklyBreakdown.map(r => r.late)])
        },
        scales: { y: { min: 0, max: 100, ticks: pctTicks, grid: { color: gridColor } }, x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 0, minRotation: 0 } } }
    }
});

@include('eccd.partials.analytics-band-charts', ['eccdBands' => $eccdBands])

// Age distribution: share of the students in each age group
chartIfPresent('ageDistChart', {
    type: 'bar',
    data: {
        labels: Object.keys(ageDistribution),
        datasets: [{
            label: L.students,
            data: shareOf(Object.values(ageDistribution)),
            backgroundColor: @json($ageColors),
            borderRadius: 6,
            maxBarThickness: 36
        }]
    },
    options: {
        responsive: true,
        indexAxis: 'y',
        plugins: { legend: { display: false }, tooltip: withCounts([Object.values(ageDistribution)]) },
        scales: { x: { min: 0, max: 100, ticks: pctTicks, grid: { color: gridColor } }, y: { grid: { display: false } } }
    }
});

// Gameplay trend: bars + line
new Chart(document.getElementById('gamePlayTrendChart'), {
    data: {
        labels: gamePlayTrend.map(r => r.week),
        datasets: [
            { type: 'bar', label: L.levels_played, data: shareOf(gamePlayTrend.map(r => r.plays)), backgroundColor: 'rgba(37, 140, 197, 0.55)', borderRadius: 4, maxBarThickness: 36, yAxisID: 'y' },
            { type: 'line', label: L.avg_accuracy, data: gamePlayTrend.map(r => r.avg_pct), borderColor: '#8ac926', backgroundColor: '#8ac926', tension: 0.35, yAxisID: 'y1', pointRadius: 3, clip: false }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { left: 12, right: 18, top: 10, bottom: 10 } },
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { callbacks: { label: ctx => ctx.datasetIndex === 0
                ? ctx.dataset.label + ': ' + ctx.raw + '% (' + gamePlayTrend[ctx.dataIndex].plays + ')'
                : ctx.dataset.label + ': ' + ctx.raw + '%' } }
        },
        scales: {
            y: { min: 0, max: 100, position: 'left', ticks: pctTicks, grid: { color: gridColor }, title: { display: true, text: L.levels + ' (%)' } },
            y1: { min: 0, max: 100, position: 'right', ticks: { callback: v => v + '%' }, grid: { display: false } },
            x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 0, minRotation: 0 } }
        }
    }
});

</script>
@endpush
