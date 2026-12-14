<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-kl-ink">{{ __('analytics.analytics_title_for', ['name' => $child->first_name]) }}</h2>
        <p class="text-kl-ink-muted text-sm">{{ __('analytics.analytics_subtitle') }}</p>
    </div>
</div>

{{-- Headline stats: overall average, attendance, domain mastery and engagement --}}
<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <x-ui.stat :title="__('analytics.stat_overall_average')" :value="$scoredActivities ? round($overallAvg).'%' : __('design.not_available')" />
    <x-ui.stat :title="__('analytics.stat_attendance_rate')" :value="$totalAttendance ? $attendanceRate.'%' : __('attendance.unavailable')" />
    <x-ui.stat :title="__('expert.standard_score')" :value="$standardScore ?? __('analytics.not_started')" />
    <x-ui.stat :title="__('analytics.stat_activities_scored')" :value="$scoredActivities" />
    <x-ui.stat :title="__('dashboard.absences')" :value="$absentCount" />
    <x-ui.stat :title="__('dashboard.late')" :value="$lateCount" />
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <x-ui.card>
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.score_trend') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.recorded_days', ['count' => $scoreTrend->count()]) }}</p>
        @if($scoreTrend->count())
        <div class="relative h-[clamp(190px,30vh,320px)] w-full"><canvas id="scoreTrendChart" aria-describedby="scoreTrendChart-note"></canvas></div>
        <x-ui.chart-note id="scoreTrendChart-note" :text="$narration['score'] ?? null" />
        @else
        <div class="h-[220px] flex items-center justify-center text-sm text-kl-ink-muted bg-kl-surface-muted rounded-lg">{{ __('analytics.no_game_scores') }}</div>
        @endif
    </x-ui.card>
    <x-ui.card>
        <h3 class="text-lg font-semibold text-kl-ink mb-3">{{ __('expert.scaled_bands') }}</h3>
        <div class="relative h-[clamp(190px,30vh,320px)] w-full"><canvas id="eccdScaledBandChart" aria-describedby="eccdScaledBandChart-note" role="img" aria-label="{{ __('expert.scaled_bands') }}"></canvas></div>
        <x-ui.chart-note id="eccdScaledBandChart-note" :text="$narration['scaled'] ?? null" />
    </x-ui.card>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <x-ui.card>
        <h3 class="text-lg font-semibold text-kl-ink mb-3">{{ __('expert.standard_bands') }}</h3>
        <div class="relative h-[clamp(190px,30vh,320px)] w-full"><canvas id="eccdStandardBandChart" aria-describedby="eccdStandardBandChart-note" role="img" aria-label="{{ __('expert.standard_bands') }}"></canvas></div>
        <x-ui.chart-note id="eccdStandardBandChart-note" :text="$narration['standard'] ?? null" />
    </x-ui.card>
    <x-ui.card>
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.area_performance') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.area_subtitle') }}</p>
        @if($areaScores->count())
        <div class="relative h-[clamp(190px,30vh,320px)] w-full"><canvas id="areaPerformanceChart" aria-describedby="areaPerformanceChart-note"></canvas></div>
        <x-ui.chart-note id="areaPerformanceChart-note" :text="$narration['areas'] ?? null" />
        @else
        <div class="h-[240px] flex items-center justify-center text-sm text-kl-ink-muted bg-kl-surface-muted rounded-lg">{{ __('analytics.no_activity_scores') }}</div>
        @endif
    </x-ui.card>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <x-ui.card>
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.game_performance') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.sessions_played', ['count' => $totalPlays]) }}</p>
        @if($gamePerformance->count())
        <div class="relative h-[clamp(190px,30vh,320px)] w-full"><canvas id="gamePerformanceChart" aria-describedby="gamePerformanceChart-note"></canvas></div>
        <x-ui.chart-note id="gamePerformanceChart-note" :text="$narration['games'] ?? null" />
        @else
        <div class="h-[240px] flex items-center justify-center text-sm text-kl-ink-muted bg-kl-surface-muted rounded-lg">{{ __('analytics.no_games_played') }}</div>
        @endif
    </x-ui.card>
    <x-ui.card>
        <h3 class="text-lg font-semibold text-kl-ink mb-1">{{ __('analytics.attendance_trend') }}</h3>
        <p class="text-xs text-kl-ink-muted mb-4">{{ __('analytics.last_8_weeks') }}</p>
        @if($attendanceTrend->sum('present') + $attendanceTrend->sum('late') + $attendanceTrend->sum('absent') + $attendanceTrend->sum('excused') > 0)
        <div class="relative h-[clamp(190px,30vh,320px)] w-full"><canvas id="attendanceTrendChart" aria-describedby="attendanceTrendChart-note"></canvas></div>
        <x-ui.chart-note id="attendanceTrendChart-note" :text="$narration['attendance'] ?? null" />
        <x-attendance.legend class="mt-3" />
        @else
        <div class="h-[240px] flex items-center justify-center text-sm text-kl-ink-muted bg-kl-surface-muted rounded-lg">{{ __('analytics.no_attendance_recent') }}</div>
        @endif
    </x-ui.card>
</div>

<x-ui.card>
    <h3 class="text-lg font-semibold text-kl-ink mb-4">{{ __('analytics.insights') }}</h3>
    @if(count($insights))
    <ul class="space-y-3">
        @foreach($insights as $insight)
        <li class="flex items-start gap-3 text-sm text-kl-ink-muted">
            <span class="mt-0.5 w-2 h-2 rounded-full bg-kl-brand-blue flex-shrink-0"></span>
            <span>{{ $insight }}</span>
        </li>
        @endforeach
    </ul>
    @else
    <p class="text-kl-ink-muted text-sm">{{ __('analytics.no_data_recorded') }}</p>
    @endif
</x-ui.card>
