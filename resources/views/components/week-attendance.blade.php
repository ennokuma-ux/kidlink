@props(['days', 'unit' => 'day'])

@php
    $days = collect($days);
    $todayKey = \Carbon\Carbon::today()->toDateString();
    $sumPresent = $days->sum('present');
    $sumLate = $days->sum('late');
    $sumAbsent = $days->sum('absent');
    $sumMarks = $sumPresent + $sumLate + $sumAbsent;
    $sumRate = $sumMarks > 0 ? (int) round((($sumPresent + $sumLate) / $sumMarks) * 100) : null;
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-kl-ink-muted">
                <th class="py-2 pr-3">{{ $unit === 'week' ? __('analytics.period_column_week') : __('analytics.week_day') }}</th>
                @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status)
                    <th class="px-2 py-2 text-center"><x-attendance.mark :status="$status" /></th>
                @endforeach
                <th class="py-2 pl-3 w-40">{{ __('analytics.week_rate') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-kl-border-soft">
            @foreach($days as $day)
                @php
                    $marks = $day['present'] + $day['late'] + $day['absent'];
                    $rate = $marks > 0 ? (int) round((($day['present'] + $day['late']) / $marks) * 100) : null;
                    $isToday = $day['date'] <= $todayKey && ($day['end'] ?? $day['date']) >= $todayKey;
                @endphp
                <tr class="{{ $isToday ? 'bg-kl-surface-muted' : '' }}">
                    <td class="py-2 pr-3 font-medium text-kl-ink whitespace-nowrap">
                        {{ $day['day'] }}
                        @if($isToday)<span class="ml-1 px-1.5 py-0.5 rounded bg-kl-primary text-kl-on-primary text-xs font-semibold">{{ __('analytics.week_today') }}</span>@endif
                    </td>
                    @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status)
                        <td class="px-2 py-2 text-center font-semibold">
                            {{ ($marks || ! empty($day['excused'])) ? ($day[strtolower($status->value)] ?? 0) : __('attendance.unavailable') }}
                        </td>
                    @endforeach
                    <td class="py-2 pl-3">
                        @if($rate === null)
                            <span class="text-xs text-kl-ink-muted">{{ __('analytics.week_none') }}</span>
                        @else
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-2 rounded-full bg-kl-border-soft overflow-hidden">
                                    <div class="h-2 rounded-full {{ $rate >= 85 ? 'bg-kl-success' : ($rate >= 60 ? 'bg-kl-warning' : 'bg-kl-danger') }}" style="width: {{ $rate }}%"></div>
                                </div>
                                <span class="w-10 text-right text-xs font-semibold text-kl-ink">{{ $rate }}%</span>
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-kl-border-soft font-bold text-kl-ink">
                <td class="py-2 pr-3">{{ __('analytics.week_total') }}</td>
                @foreach(\App\Modules\Attendance\Enums\AttendanceStatus::cases() as $status)
                    <td class="px-2 py-2 text-center">{{ $days->sum(strtolower($status->value)) }}</td>
                @endforeach
                <td class="py-2 pl-3 text-right text-xs">{{ $sumRate === null ? '' : $sumRate.'%' }}</td>
            </tr>
        </tfoot>
    </table>
</div>
<p class="mt-3 text-xs text-kl-ink-muted">
    @if($sumRate === null)
        {{ __('analytics.week_empty') }}
    @else
        {{ __('analytics.week_summary', ['rate' => $sumRate, 'attended' => $sumPresent + $sumLate, 'total' => $sumMarks]) }}
    @endif
</p>
