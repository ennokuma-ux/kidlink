{{--
    Score by category per student: heading, filters, one page of rows and the pager.
    Rendered inside the dashboard card and on its own by DashboardController::partial().
    Needs: $scoreRows, $scorePager, $scoreSection, $scoreStudent, $scorePlacements, $availableSections
--}}
@php
    $gameTypes = \App\Services\AnalyticsService::GAME_TYPES;
    $eccdDomains = \App\Services\AnalyticsService::ECCD_DOMAINS;
    $partialUrl = route('teacher.dashboard.partial', 'scores');
@endphp
<h3 class="text-lg font-semibold text-kl-ink mb-1">
    {{ $scoreStudent ? __('analytics.score_by_category') : __('analytics.score_by_category_per_student') }}
</h3>
<p class="text-xs text-kl-ink-muted mb-4">
    @if($scoreStudent)
        {{ __('analytics.category_blurb_selected') }}
    @else
        {{ __('analytics.category_blurb_cohort') }}
    @endif
</p>

<form method="GET" action="{{ route('teacher.dashboard') }}" class="flex flex-wrap items-end gap-3 mb-4"
      data-partial-form data-no-loader data-partial-url="{{ $partialUrl }}" data-reset="score_page">
    {{-- Only used without JavaScript; with it the live URL is the source of truth. --}}
    @foreach(request()->except(['score_section','score_student','score_page','intervention_page']) as $key => $value)
        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <label class="text-xs font-semibold text-kl-ink-muted">{{ __('analytics.th_section') }}
        <select name="score_section" class="block mt-1 rounded-lg border border-kl-border px-3 py-2 text-sm" onchange="this.form.score_student.value='';this.form.requestSubmit()">
        <option value="">{{ __('analytics.leaderboard_all_sections') }}</option>
            @foreach($availableSections as $option)<option value="{{ $option }}" @selected($scoreSection === $option)>{{ ($scoreSectionLabels[$option] ?? null)?->section_display ?? ($scoreSectionLabels[$option] ?? null)?->display_name ?? \App\Models\Student::sectionLabel($option) }}</option>@endforeach
        </select>
    </label>
    <x-records.child-picker name="score_student" :selected="$scoreStudent" :section="$scoreSection" />
</form>

<div class="overflow-x-auto">
    <table class="w-full min-w-[980px]">
        <thead class="bg-kl-table-head">
            <tr>
                <th rowspan="2" class="px-3 py-2 text-left text-xs font-semibold text-kl-ink uppercase">{{ __('analytics.th_student') }}</th>
                <th rowspan="2" class="px-3 py-2 text-left text-xs font-semibold text-kl-ink uppercase">{{ __('analytics.th_section') }}</th>
                <th colspan="{{ count($gameTypes) }}" class="px-3 py-2 text-center text-xs font-semibold text-kl-primary uppercase">{{ __('analytics.th_game_accuracy') }}</th>
                <th colspan="{{ count($eccdDomains) }}" class="px-3 py-2 text-center text-xs font-semibold text-kl-on-violet-container uppercase">{{ __('expert.scaled_score') }}</th>
                <th rowspan="2" class="px-3 py-2 text-center text-xs font-semibold text-kl-ink uppercase">{{ __('analytics.th_game_avg') }}</th>
                <th rowspan="2" class="px-3 py-2 text-center text-xs font-semibold text-kl-ink uppercase">{{ __('analytics.th_eccd_avg') }}</th>
                <th colspan="{{ count($gameTypes) }}" class="px-3 py-2 text-center text-xs font-semibold text-kl-warning uppercase">{{ __('analytics.th_points_earned') }}</th>
                <th rowspan="2" class="px-3 py-2 text-center text-xs font-semibold text-kl-warning uppercase">{{ __('analytics.th_total_pts') }}</th>
            </tr>
            <tr>
                @foreach($gameTypes as $game)
                    <th class="px-2 py-2 text-center text-xs font-semibold text-kl-ink-muted uppercase">{{ ucfirst($game) }}</th>
                @endforeach
                @foreach($eccdDomains as $domain)
                    <th class="px-2 py-2 text-center text-xs font-semibold text-kl-ink-muted uppercase" title="{{ $domain }}">{{ \App\Services\AnalyticsService::ECCD_DOMAIN_SHORT[$domain] ?? $domain }}</th>
                @endforeach
                @foreach($gameTypes as $game)
                    <th class="px-2 py-2 text-center text-xs font-semibold text-kl-ink-muted uppercase">{{ ucfirst($game) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-kl-border-soft">
            @foreach($scoreRows as $row)
                <tr class="hover:bg-kl-table-head transition">
                    <td class="px-3 py-2.5 whitespace-nowrap font-medium text-kl-ink">{{ $row['name'] }}</td>
                    <td class="px-3 py-2.5">
                        @php($placement = $scorePlacements[$row['student_id']])
                        <x-records.label :token="$placement->section_token">{{ $placement->section_display }}</x-records.label>
                    </td>
                    @foreach($gameTypes as $game)
                        <td class="px-2 py-2.5 text-center text-sm"><x-score-cell :value="$row['games'][$game] ?? null" /></td>
                    @endforeach
                    @foreach($eccdDomains as $domain)
                        <td class="px-2 py-2.5 text-center text-sm">{{ $row['domains'][$domain] ?? null ?? __('analytics.not_started') }}</td>
                    @endforeach
                    <td class="px-3 py-2.5 text-center text-sm"><x-score-cell :value="$row['game_overall']" /></td>
                    <td class="px-3 py-2.5 text-center text-sm">{{ $row['domain_overall'] ?? __('analytics.not_started') }}</td>
                    @foreach($gameTypes as $game)
                        <td class="px-2 py-2.5 text-center text-sm text-kl-ink-muted">
                            @if(isset($row['points'][$game]))
                                <span>{{ number_format($row['points'][$game]) }}</span>
                            @else
                                <span class="text-kl-ink-muted" title="{{ __('analytics.no_points_yet') }}">-</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="px-3 py-2.5 text-center"><span class="font-bold text-kl-warning">{{ number_format($row['total_points']) }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<x-dash-pager :paginator="$scorePager" param="score_page" :url="$partialUrl" :label="__('design.pager_students')" />

<p class="text-xs text-kl-ink-muted mt-3">
    <span class="text-kl-success font-bold">&#8805;75%</span> {{ __('analytics.legend_on_track') }} &middot;
    <span class="text-kl-warning font-bold">50-74%</span> {{ __('analytics.legend_needs_practice') }} &middot;
    <span class="text-kl-danger font-bold">&lt;50%</span> {{ __('analytics.legend_priority') }}
</p>
