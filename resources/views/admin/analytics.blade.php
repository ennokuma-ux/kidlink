@extends('layouts.admin')

@section('title', __('analytics.title_admin'))
@section('page-title', __('analytics.page_title_admin'))

@section('page-subtitle', __('admin_revision.analytics_sub'))

@section('content')
{{-- Charts size to the screen, not to the card's width: a full-width chart used to
     grow as tall as it was wide. Chart.js fills this box (maintainAspectRatio is off). --}}
<style>
    /* Padding keeps axis labels and legends off the card edge; the cards sit a full gap apart. */
    .chart-box { position: relative; box-sizing: border-box; width: 100%; max-width: 100%; min-width: 0; overflow: hidden; padding: 0.5rem 0.5rem 0.75rem; height: clamp(210px, 32vh, 340px); }
    .chart-box > canvas { max-width: 100%; }
    .chart-box--tall { height: clamp(250px, 40vh, 420px); }
</style>


<x-analytics-scope-bar route="admin.analytics.index" :scope="$scope" :section="$section" :student="$selectedStudent"
                       :sort="$sort" :shown="$scopeCount" :total="$totalStudents" :legend="$sectionLegend" />

@php
    $analyticsCategories = config('kidlink.analytics.categories');
    $category = in_array(request('category'), $analyticsCategories, true) && ! $selectedStudent ? request('category') : $analyticsCategories[0];
@endphp
<div x-data="{ category: @js($category) }" data-analytics-categories
    x-init="$watch('category', value => { const url = new URL(window.location.href); url.searchParams.set('category', value); history.replaceState(history.state, '', url); window.dispatchEvent(new Event('resize')); })">
@unless($selectedStudent)
    <x-ui.card class="mb-6">
        <label for="analytics-category" class="block text-sm font-semibold text-kl-ink">{{ __('analytics.category_label') }}</label>
        <p class="mt-0.5 text-sm text-kl-ink-muted">{{ __('analytics.category_help') }}</p>
        <select id="analytics-category" x-model="category" class="kl-control mt-3 w-full sm:w-80" data-analytics-category-select>
            @foreach($analyticsCategories as $option)
                <option value="{{ $option }}" @selected($category === $option)>{{ __('analytics.categories.'.$option) }}</option>
            @endforeach
        </select>
    </x-ui.card>
@endunless

<div x-show="category === 'children'" data-analytics-category="children">
<div class="mb-6 grid gap-4 md:grid-cols-3">
    <x-ui.stat :label="__('analytics.stat_attendance_rate')" :value="$summary['attendance_rate'].'%'" />
    <x-ui.stat :label="__('admin_revision.assessment_count')" :value="number_format($assessmentCount)" />
    <x-ui.stat :label="__('analytics.stat_game_levels_played')" :value="number_format($summary['games_played'])" />
</div>

<x-ui.card :title="__('admin_revision.domain_bands')" class="mb-6 space-y-4">
    @forelse($eccdBands['domains'] as $index => $domain)
        @php
            $bands = array_column($eccdBands['scaled'], 'data', 'label');
            $total = array_sum(array_column(array_values($bands), $index));
        @endphp
        <section class="space-y-2 border-b border-kl-border-soft pb-4 last:border-0 last:pb-0">
            <h3 class="font-semibold">{{ $domain }}</h3>
            @if($total)
                @foreach($bands as $label => $data)
                    @continue(!$data[$index])
                    @php
                        $color = match (\App\Support\RecordColors::token('band', $label)) {
                        'danger' => 'red', 'warning' => 'yellow', 'info' => 'blue', 'primary' => 'purple', default => 'green',
                    };
                    @endphp
                    <x-ui.progress :label="$label" :value="$data[$index]" :max="$total" :color="$color" :value-label="__('common.of_total', ['count' => $data[$index], 'total' => $total])" />
                @endforeach
            @else
                <p class="text-sm text-kl-ink-muted">{{ __('admin_revision.not_assessed') }}</p>
            @endif
        </section>
    @empty
        <p class="text-sm text-kl-ink-muted">{{ __('admin_revision.not_assessed') }}</p>
    @endforelse
</x-ui.card>

{{-- Stated outright, above the stats: a missing record cannot be seen in an average --}}
<x-intervention-panel :recommendations="$recommendations" :missing-records="$missingRecords"
    route="admin.recommendations.index" :student="$selectedStudent" />
</div>
@php
    $overviewCategory = $selectedStudent ? 'children' : 'system';
@endphp
<div x-show="category === '{{ $overviewCategory }}'" data-analytics-category="{{ $overviewCategory }}">
{{-- Narrative overview built from the live figures --}}
<div class="bg-kl-surface border border-kl-border rounded-xl p-5 mb-6">
    <h3 class="text-sm font-bold text-kl-primary uppercase tracking-wide mb-2">
        {{ $selectedStudent ? __('analytics.heading_student_overview') : __('analytics.heading_system_overview') }}
    </h3>
    <p class="text-kl-ink-muted leading-relaxed">
        @if($selectedStudent)
            @php
                $adminAgeWord = trans_choice('analytics.year_word', (int) $averageAge);
                $adminGameWord = trans_choice('analytics.game_level_word', $summary['games_played']);
                $adminPointWord = trans_choice('analytics.point_word', $summary['points_awarded']);
            @endphp
            {{ __('analytics.admin_student_narr', [
                'name' => $selectedStudent->name,
                'section' => \App\Models\Student::sectionLabel($selectedStudent->class_name),
                'age' => $averageAge,
                'ageword' => $adminAgeWord,
                'games' => number_format($summary['games_played']),
                'gamelevels' => $adminGameWord,
                'pct' => $summary['avg_game_pct'],
                'points' => number_format($summary['points_awarded']),
                'pointword' => $adminPointWord,
                'rate' => $summary['attendance_rate'],
            ]) }}
        @else
            @php
                $systemTeacherWord = trans_choice('analytics.teacher_word', $system['teachers']);
                $systemAdminWord = trans_choice('analytics.admin_word', $system['admins']);
                $systemPointWord = trans_choice('analytics.point_word', $system['points_awarded']);
            @endphp
            {{ __('analytics.system_head', [
                'students' => $system['students_enrolled'],
                'age' => $averageAge,
                'teachers' => $system['teachers'],
                'teacherword' => $systemTeacherWord,
                'parents' => $system['parents'],
                'admins' => $system['admins'],
                'adminword' => $systemAdminWord,
                'levels' => number_format($system['game_levels_played']),
                'points' => number_format($system['points_awarded']),
                'pointword' => $systemPointWord,
                'pct' => $summary['avg_game_pct'],
                'rate' => $summary['attendance_rate'],
            ]) }}
            @if($lowestAccuracy !== null)
                {{ __('analytics.system_lowest', ['pct' => $lowestAccuracy]) }}
            @endif
        @endif
    </p>
</div>


{{-- Headline stats. A single-student view swaps the centre-wide counters for
     that child's own numbers, so the page never mixes the two scales. --}}
@if($selectedStudent)
<div class="grid grid-cols-2 lg:grid-cols-4 gap-8 mb-8">
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 ">
        <p class="text-kl-ink-muted text-sm">{{ __('analytics.stat_game_levels_played') }}</p>
        <p class="text-3xl font-bold text-kl-ink">{{ number_format($summary['games_played']) }}</p>
        <p class="text-xs text-kl-ink-muted mt-1">{{ __('analytics.stat_avg_accuracy_suffix', ['pct' => $summary['avg_game_pct']]) }}</p>
    </div>
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 ">
        <p class="text-kl-ink-muted text-sm">{{ __('analytics.stat_attendance_rate') }}</p>
        <p class="text-3xl font-bold text-kl-ink">{{ $summary['attendance_rate'] }}%</p>
        <p class="text-xs text-kl-ink-muted mt-1">{{ __('analytics.line_absences_late', ['abs' => $summary['absences'], 'late' => $summary['late_count']]) }}</p>
    </div>
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 ">
        <p class="text-kl-ink-muted text-sm">{{ __('analytics.stat_points_awarded') }}</p>
        <p class="text-3xl font-bold text-kl-ink">{{ number_format($summary['points_awarded']) }}</p>
        <p class="text-xs text-kl-ink-muted mt-1">{{ __('analytics.stat_all_time') }}</p>
    </div>
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 ">
        <p class="text-kl-ink-muted text-sm">{{ __('analytics.stat_age') }}</p>
        <p class="text-3xl font-bold text-kl-ink">{{ $averageAge }}</p>
        <p class="text-xs text-kl-ink-muted mt-1">{{ \App\Models\Student::sectionLabel($selectedStudent->class_name) }}</p>
    </div>
</div>
@else
<div class="grid grid-cols-2 lg:grid-cols-4 gap-8 mb-8">
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 ">
        <p class="text-kl-ink-muted text-sm">{{ __('analytics.stat_total_accounts') }}</p>
        <p class="text-3xl font-bold text-kl-ink">{{ $system['total_users'] }}</p>
        <p class="text-xs text-kl-ink-muted mt-1">{{ __('analytics.stat_inactive', ['count' => $system['inactive_users']]) }}</p>
    </div>
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 ">
        <p class="text-kl-ink-muted text-sm">{{ __('analytics.stat_game_levels_played') }}</p>
        <p class="text-3xl font-bold text-kl-ink">{{ number_format($system['game_levels_played']) }}</p>
        <p class="text-xs text-kl-ink-muted mt-1">{{ __('analytics.stat_avg_accuracy_suffix', ['pct' => $summary['avg_game_pct']]) }}</p>
    </div>
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 ">
        <p class="text-kl-ink-muted text-sm">{{ __('analytics.stat_points_awarded') }}</p>
        <p class="text-3xl font-bold text-kl-ink">{{ number_format($system['points_awarded']) }}</p>
        <p class="text-xs text-kl-ink-muted mt-1">{{ __('analytics.stat_all_time') }}</p>
    </div>
</div>
@endif
</div>

<div x-show="category === 'system'" data-analytics-category="system">
@unless($selectedStudent)
{{-- Data quality --}}
<div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 mb-6">
    <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.dq_title') }}</h3>
    <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.dq_subtitle') }}</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($dataQuality as $check)
            <div class="p-4 rounded-lg border-l-4
                {{ $check['severity'] === 'high' ? 'bg-kl-danger-container border-kl-danger' : ($check['severity'] === 'medium' ? 'bg-kl-warning-container border-kl-brand-yellow' : ($check['severity'] === 'low' ? 'bg-kl-info-container border-kl-primary' : 'bg-kl-success-container border-kl-brand-green')) }}">
                <p class="text-2xl font-bold text-kl-ink">{{ $check['count'] }}</p>
                <p class="text-xs text-kl-ink-muted mt-1">{{ $check['label'] }}</p>
            </div>
        @endforeach
    </div>
</div>

{{-- Growth --}}
<div class="mb-8">
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6">
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.growth_title') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.growth_subtitle') }}</p>
        <div class="chart-box"><canvas id="roleGrowthChart" aria-describedby="roleGrowthChart-note"></canvas></div>
        <x-ui.chart-note id="roleGrowthChart-note" :text="$narration['growth'] ?? null" />
    </div>
</div>
@endunless
</div>

<div x-show="category === 'children'" data-analytics-category="children">
{{-- Attendance + engagement --}}
<div class="grid grid-cols-1 2xl:grid-cols-2 gap-6 mb-8">
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6">
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.centre_attendance_title') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.centre_attendance_subtitle') }}</p>
        <div class="chart-box"><canvas id="attendanceChart" aria-describedby="attendanceChart-note"></canvas></div>
        <x-ui.chart-note id="attendanceChart-note" :text="$narration['attendance'] ?? null" />
        <x-attendance.legend class="mt-3" />
    </div>
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6">
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.weekly_trend_title') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.weekly_subtitle_short') }}</p>
        <div class="chart-box"><canvas id="gamePlayTrendChart" aria-describedby="gamePlayTrendChart-note"></canvas></div>
        <x-ui.chart-note id="gamePlayTrendChart-note" :text="$narration['games'] ?? null" />
    </div>
</div>

{{-- This week, day by day --}}
<div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 mb-6">
    <x-attendance-period-header :period="$attendancePeriod" :keep="$attendanceKeep" />
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <div class="min-w-0">
            <div class="chart-box"><canvas id="weeklyBreakdownChart" aria-describedby="weeklyBreakdownChart-note"></canvas></div>
            <x-ui.chart-note id="weeklyBreakdownChart-note" :text="$narration['weekday'] ?? null" />
            <x-attendance.legend class="mt-3" />
        </div>
        <x-week-attendance :days="$weeklyBreakdown" :unit="$attendancePeriod['mode'] === 'month' ? 'week' : 'day'" />
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6">
        <h3 class="text-lg font-semibold text-kl-ink mb-3">{{ __('expert.scaled_bands') }}</h3>
        <div class="chart-box"><canvas id="eccdScaledBandChart" aria-describedby="eccdScaledBandChart-note" role="img" aria-label="{{ __('expert.scaled_bands') }}"></canvas></div>
        <x-ui.chart-note id="eccdScaledBandChart-note" :text="$narration['scaled'] ?? null" />
    </div>
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6">
        <h3 class="text-lg font-semibold text-kl-ink mb-3">{{ __('expert.standard_bands') }}</h3>
        <div class="chart-box"><canvas id="eccdStandardBandChart" aria-describedby="eccdStandardBandChart-note" role="img" aria-label="{{ __('expert.standard_bands') }}"></canvas></div>
        <x-ui.chart-note id="eccdStandardBandChart-note" :text="$narration['standard'] ?? null" />
    </div>
</div>
@unless($selectedStudent)
<div class="grid grid-cols-1 gap-8 mb-8">
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6">
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.game_perf_breakdown') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.gp_subtitle') }}</p>
        <div class="chart-box"><canvas id="gamePopularityChart" aria-describedby="gamePopularityChart-note"></canvas></div>
        <x-ui.chart-note id="gamePopularityChart-note" :text="$narration['popularity'] ?? null" />
    </div>
</div>
@endunless

{{-- Same per-game attempt, accuracy and best-level figures shown to teachers. --}}
<div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-4 mb-8">
    <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.game_perf_breakdown') }}</h3>
    <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.gp_subtitle') }}</p>
    <x-ui.table :columns="[__('analytics.th_game'), __('analytics.th_levels_played'), __('analytics.th_avg_accuracy'), __('analytics.th_highest_level'), __('analytics.th_interpretation')]" :caption="__('analytics.game_perf_breakdown')">
        @foreach($gamePerformance as $game => $gameStats)
                <tr role="row">
                    <x-ui.table-cell :label="__('analytics.th_game')">{{ $game }}</x-ui.table-cell>
                    @if($gameStats)
                        <x-ui.table-cell :label="__('analytics.th_levels_played')" mono>{{ $gameStats['attempts'] }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('analytics.th_avg_accuracy')" mono>{{ $gameStats['avg_pct'] }}%</x-ui.table-cell>
                        <x-ui.table-cell :label="__('analytics.th_highest_level')" mono>{{ $gameStats['best_level'] }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('analytics.th_interpretation')">{{ $gameStats['avg_pct'] >= 75 ? __('analytics.interp_confident') : ($gameStats['avg_pct'] >= 50 ? __('analytics.interp_progress') : __('analytics.interp_reteach')) }}</x-ui.table-cell>
                    @else
                        <x-ui.table-cell :label="__('analytics.th_levels_played')" mono>0</x-ui.table-cell><x-ui.table-cell :label="__('analytics.th_avg_accuracy')" mono>-</x-ui.table-cell><x-ui.table-cell :label="__('analytics.th_highest_level')" mono>-</x-ui.table-cell><x-ui.table-cell :label="__('analytics.th_interpretation')">{{ __('analytics.not_started') }}</x-ui.table-cell>
                    @endif
                </tr>
                @endforeach
    </x-ui.table>
</div>
</div>

@unless($selectedStudent)
<div x-show="category === 'cdw'" data-analytics-category="cdw">
{{-- Teacher workload --}}
<div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6 mb-6" data-ajax-filter-scope>
    <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.teacher_caseload') }}</h3>
    <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.tc_subtitle') }}</p>
    <x-ui.table :columns="[__('analytics.th_teacher'), __('analytics.th_students'), __('analytics.th_active'), __('analytics.th_levels_played'), __('analytics.th_avg_accuracy'), __('expert.average_standard_score'), __('analytics.th_rating')]" :caption="__('analytics.teacher_caseload')" :is-empty="$teacherWorkload->isEmpty()">
        <x-slot:empty><x-ui.empty-state :message="__('analytics.no_teacher_accounts')" /></x-slot:empty>
        @foreach($teacherWorkload as $t)
                <tr role="row">
                    <x-ui.table-cell :label="__('analytics.th_teacher')">{{ $t['name'] }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('analytics.th_students')" mono>{{ $t['students'] }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('analytics.th_active')" mono>{{ $t['active_students'] }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('analytics.th_levels_played')" mono>{{ $t['plays'] }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('analytics.th_avg_accuracy')" mono>{{ $t['avg_pct'] }}%</x-ui.table-cell>
                    <x-ui.table-cell :label="__('expert.average_standard_score')" mono>{{ $t['eccd_score'] ?? __('analytics.not_started') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="__('analytics.th_rating')">
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold
                            {{ $t['avg_pct'] >= 75 ? 'bg-kl-success-container text-kl-on-success-container' : ($t['avg_pct'] >= 50 ? 'bg-kl-warning-container text-kl-on-warning-container' : 'bg-kl-danger-container text-kl-on-danger-container') }}">
                            {{ $describe($t['avg_pct']) }}
                        </span>
                    </x-ui.table-cell>
                </tr>
                @endforeach
    </x-ui.table>
    <x-school-year.pagination :paginator="$teacherWorkload" />
</div>
</div>

<div x-show="category === 'children'" data-analytics-category="children">
{{-- Student tables --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6" data-ajax-filter-scope>
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.top_performing') }}</h3>
        <x-ui.chart-note id="top-performing-note" class="mb-3" :text="$narration['top'] ?? null" />
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.tp_subtitle') }}</p>
        <x-ui.table :columns="[__('analytics.th_student'), ...array_values(array_map('ucfirst', \App\Services\AnalyticsService::GAME_TYPES)), __('analytics.th_avg'), __('analytics.th_points'), __('analytics.th_plays')]" :caption="__('analytics.top_performing')" :is-empty="$topStudents->isEmpty()">
        <x-slot:empty><x-ui.empty-state :message="__('analytics.no_game_data')" /></x-slot:empty>
        @foreach($topStudents as $s)
                    <tr role="row">
                        <x-ui.table-cell :label="__('analytics.th_student')">
                            <p class="font-medium text-kl-ink whitespace-nowrap">{{ $s['name'] }}</p>
                            <p class="text-xs text-kl-ink-muted inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ \App\Models\Student::colorForSection($s['class_name']) }}"></span>
                                {{ \App\Models\Student::sectionLabel($s['class_name']) }}
                            </p>
                        </x-ui.table-cell>
                        @foreach(\App\Services\AnalyticsService::GAME_TYPES as $game)
                            <x-ui.table-cell :label="ucfirst($game)"><x-score-cell :value="$s['games'][$game] ?? null" /></x-ui.table-cell>
                        @endforeach
                        <x-ui.table-cell :label="__('analytics.th_avg')" mono>
                            <span class="font-bold text-kl-success">{{ $s['avg_pct'] }}%</span>
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="__('analytics.th_points')" mono>{{ number_format($s['total_points'] ?? 0) }}</x-ui.table-cell>
                        <x-ui.table-cell :label="__('analytics.th_plays')" mono>{{ $s['plays'] }}</x-ui.table-cell>
                    </tr>
                    @endforeach
    </x-ui.table>
        <x-school-year.pagination :paginator="$topStudents" />
    </div>

    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6" data-ajax-filter-scope>
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.needing_support') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.rs_subtitle') }}</p>
        <x-ui.table :columns="[__('analytics.th_student'), __('analytics.th_teacher'), ...array_values(array_map('ucfirst', \App\Services\AnalyticsService::GAME_TYPES)), __('analytics.th_avg'), __('analytics.th_points')]" :caption="__('analytics.needing_support')" :is-empty="$needsSupport->isEmpty()">
        <x-slot:empty><x-ui.empty-state :message="__('analytics.no_game_data')" /></x-slot:empty>
        @foreach($needsSupport as $s)
                    <tr role="row">
                        <x-ui.table-cell :label="__('analytics.th_student')">
                            <p class="font-medium text-kl-ink whitespace-nowrap">{{ $s['name'] }}</p>
                            <p class="text-xs text-kl-ink-muted inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ \App\Models\Student::colorForSection($s['class_name']) }}"></span>
                                {{ \App\Models\Student::sectionLabel($s['class_name']) }}
                            </p>
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="__('analytics.th_teacher')">{{ $s['teacher'] ?? __('analytics.unassigned') }}</x-ui.table-cell>
                        @foreach(\App\Services\AnalyticsService::GAME_TYPES as $game)
                            <x-ui.table-cell :label="ucfirst($game)"><x-score-cell :value="$s['games'][$game] ?? null" /></x-ui.table-cell>
                        @endforeach
                        <x-ui.table-cell :label="__('analytics.th_avg')" mono>
                            <span class="font-bold {{ $s['avg_pct'] < 50 ? 'text-kl-danger' : 'text-kl-warning' }}">{{ $s['avg_pct'] }}%</span>
                        </x-ui.table-cell>
                        <x-ui.table-cell :label="__('analytics.th_points')" mono>{{ number_format($s['total_points'] ?? 0) }}</x-ui.table-cell>
                    </tr>
                    @endforeach
    </x-ui.table>
        <x-school-year.pagination :paginator="$needsSupport" />
    </div>
</div>
</div>
@endunless

<div x-show="category === 'children'" data-analytics-category="children">
@unless($selectedStudent)
<div class="grid grid-cols-1 gap-6">

    <div class="bg-kl-surface rounded-3xl border border-kl-border-soft p-6">
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.students_per_class') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.spc_subtitle') }}</p>
        @if(count($classDistribution))
            <div class="chart-box chart-box--tall"><canvas id="classChart" aria-describedby="classChart-note"></canvas></div>
            <x-ui.chart-note id="classChart-note" :text="$narration['classes'] ?? null" />
        @else
            <p class="text-sm text-kl-ink-muted py-12 text-center">{{ __('analytics.no_enrolments_yet') }}</p>
        @endif
    </div>
</div>
@endunless
</div>
</div>
@endsection

@push('scripts')
<script src="{{ \App\Support\Asset::v('js/chart.umd.min.js') }}"></script>
<script data-page-script>
Chart.defaults.maintainAspectRatio = false;
const chartIfPresent = (id, config) => { const el = document.getElementById(id); if (el) new Chart(el, config); };
const roleGrowth = @json($roleGrowth);
const attendanceRate = @json($attendanceRate);
const weeklyBreakdown = @json($weeklyBreakdown);
const gamePerformance = @json($gamePerformance);
const gamePlayTrend = @json($gamePlayTrend);
const classDistribution = @json($classDistribution);

const gridColor = @json(config('kidlink.theme.adult.border-soft'));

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
    'teachers': @json(__('analytics.chart_teachers')),
    'parents': @json(__('analytics.chart_parents')),
    'students': @json(__('analytics.chart_students')),
    'present_rate': @json(__('expert.attendance_rate')),
    'levels_played': @json(__('analytics.chart_levels_played')),
    'avg_accuracy': @json(__('analytics.chart_avg_accuracy')),
    'levels': @json(__('analytics.chart_levels')),
    'pct_achieved': @json(__('analytics.chart_pct_achieved')),
    'indicators_pct': @json(__('analytics.chart_indicators', ['pct' => ':pct', 'count' => ':count'])),
    'unique_students': @json(__('analytics.chart_unique_students')),
    'students_tooltip': @json(__('analytics.chart_students_tooltip', ['label' => ':label', 'count' => ':count'])),
};

chartIfPresent('roleGrowthChart', {
    type: 'bar',
    data: {
        labels: roleGrowth.map(r => r.month),
        datasets: [
            { label: L.teachers, data: shareOf(roleGrowth.map(r => r.teachers)), backgroundColor: @json(config('kidlink.theme.brand.blue')), borderRadius: 4, maxBarThickness: 28 },
            { label: L.parents, data: shareOf(roleGrowth.map(r => r.parents)), backgroundColor: @json(config('kidlink.theme.brand.green')), borderRadius: 4, maxBarThickness: 28 },
            { label: L.students, data: shareOf(roleGrowth.map(r => r.students)), backgroundColor: @json(config('kidlink.theme.brand.yellow')), borderRadius: 4, maxBarThickness: 28 }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' }, tooltip: withCounts([roleGrowth.map(r => r.teachers), roleGrowth.map(r => r.parents), roleGrowth.map(r => r.students)]) },
        scales: { y: { min: 0, max: 100, ticks: pctTicks, grid: { color: gridColor } }, x: { grid: { display: false } } }
    }
});

@include('components.attendance.chart-colors')

// Builds chart series with both the displayed share and the underlying count.
const attendanceDatasets = (rows, stack) => {
    // Totals the recorded marks used as the denominator in each bar.
    const totals = rows.map(row => row.present + row.late + row.absent + row.excused);
    return Object.entries(attendanceStatuses).map(
        // Adds one labeled bar series for each attendance status.
        ([key, status]) => ({
            type: 'bar',
            label: status.label,
            data: rows.map((row, index) => totals[index] ? Math.round((row[key] / totals[index]) * 1000) / 10 : 0),
            counts: rows.map(row => row[key]),
            backgroundColor: attendanceColor(status.token),
            maxBarThickness: 36,
            borderRadius: 4,
            stack
        })
    );
};

// Includes the recorded count in a status tooltip alongside the percentage.
const attendanceTooltip = context => context.dataset.label + ': ' + context.raw + '%'
    + (context.dataset.counts ? ' (' + context.dataset.counts[context.dataIndex] + ')' : '');

new Chart(document.getElementById('weeklyBreakdownChart'), {
    type: 'bar',
    data: {
        labels: weeklyBreakdown.map(r => r.day),
        datasets: attendanceDatasets(weeklyBreakdown)
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: attendanceTooltip } } },
        scales: { y: { min: 0, max: 100, ticks: pctTicks, grid: { color: gridColor } }, x: { grid: { display: false } } }
    }
});

new Chart(document.getElementById('attendanceChart'), {
    data: {
        labels: attendanceRate.map(r => r.month),
        datasets: [
            ...attendanceDatasets(attendanceRate, 'a'),
            { type: 'line', label: L.present_rate, data: attendanceRate.map(r => r.rate), borderColor: attendanceColor('primary'), borderWidth: 2, tension: 0.35, pointRadius: 3 }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    // Identifies only the rate line here, with status icons in the adjacent legend.
                    filter: item => item.datasetIndex === Object.keys(attendanceStatuses).length
                }
            },
            tooltip: { callbacks: { label: attendanceTooltip } }
        },
        scales: {
            y: { min: 0, max: 100, stacked: true, ticks: pctTicks, grid: { color: gridColor } },
            x: { stacked: true, grid: { display: false } }
        }
    }
});

new Chart(document.getElementById('gamePlayTrendChart'), {
    data: {
        labels: gamePlayTrend.map(r => r.week),
        datasets: [
            { type: 'bar', label: L.levels_played, data: shareOf(gamePlayTrend.map(r => r.plays)), backgroundColor: @json(config('kidlink.theme.brand.blue')), borderRadius: 4, maxBarThickness: 36, yAxisID: 'y' },
            { type: 'line', label: L.avg_accuracy, data: gamePlayTrend.map(r => r.avg_pct), borderColor: @json(config('kidlink.theme.brand.green')), backgroundColor: @json(config('kidlink.theme.brand.green')), tension: 0.35, yAxisID: 'y1', pointRadius: 3 }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { callbacks: { label: ctx => ctx.datasetIndex === 0
                ? ctx.dataset.label + ': ' + ctx.raw + '% (' + gamePlayTrend[ctx.dataIndex].plays + ')'
                : ctx.dataset.label + ': ' + ctx.raw + '%' } }
        },
        scales: {
            y: { min: 0, max: 100, position: 'left', ticks: pctTicks, grid: { color: gridColor }, title: { display: true, text: L.levels + ' (%)' } },
            y1: { min: 0, max: 100, position: 'right', ticks: { callback: v => v + '%' }, grid: { display: false } },
            x: { grid: { display: false } }
        }
    }
});

@include('eccd.partials.analytics-band-charts', ['eccdBands' => $eccdBands])

chartIfPresent('gamePopularityChart', {
    data: {
        labels: Object.keys(gamePerformance),
        datasets: [
            { type: 'bar', label: L.levels_played, data: Object.values(gamePerformance).map(g => g ? g.attempts : 0), backgroundColor: @json(config('kidlink.theme.brand.yellow')), borderRadius: 4, maxBarThickness: 36, yAxisID: 'y' },
            { type: 'line', label: L.avg_accuracy, data: Object.values(gamePerformance).map(g => g ? g.avg_pct : 0), borderColor: @json(config('kidlink.theme.brand.blue')), backgroundColor: @json(config('kidlink.theme.brand.blue')), tension: 0.35, yAxisID: 'y1', pointRadius: 4 }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { callbacks: { label: ctx => ctx.dataset.label + ': ' + ctx.raw + (ctx.datasetIndex === 0 ? '' : '%') } }
        },
        scales: {
            y: { beginAtZero: true, position: 'left', ticks: { precision: 0 }, grid: { color: gridColor }, title: { display: true, text: L.levels_played } },
            y1: { min: 0, max: 100, position: 'right', ticks: { callback: v => v + '%' }, grid: { display: false } },
            x: { grid: { display: false }, ticks: { capitalize: true } }
        }
    }
});

if (classDistribution.length) {
    chartIfPresent('classChart', {
        type: 'doughnut',
        data: {
            labels: classDistribution.map(c => c.class_name),
            datasets: [{
                data: classDistribution.map(c => c.total),
                // Each section keeps its own colour, matching the legend above.
                backgroundColor: classDistribution.map(c => c.color),
                borderWidth: 2,
                borderColor: @json(config('kidlink.theme.adult.surface'))
            }]
        },
        options: {
            responsive: true,
            cutout: '55%',
            plugins: {
                legend: { position: 'right' },
                tooltip: { callbacks: { label: ctx => L.students_tooltip.replace(':label', ctx.label).replace(':count', ctx.raw) } }
            }
        }
    });
}
</script>
@endpush
