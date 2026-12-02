<?php

namespace App\Modules\Attendance\Actions;

use App\Models\Attendance;
use App\Models\Student;
use App\Modules\Attendance\Enums\AttendanceStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class ReadParentAttendance
{
    // Builds the selected child's calendar and recent monthly totals from published attendance.
    public function execute(Student $child, mixed $requestedMonth): array
    {
        $thisMonth = CarbonImmutable::today()->startOfMonth();
        $month = $this->resolveMonth($requestedMonth, $thisMonth);
        $query = Attendance::submitted()->where('student_id', $child->id);
        $attendances = (clone $query)->where('date', '>=', $month->toDateString())
            ->where('date', '<', $month->addMonth()->toDateString())
            ->orderBy('date')->orderBy('id')->get(['date', 'status', 'corrected_at']);

        $counts = $this->counts($attendances->countBy('status')->all());
        $monthlyChart = $this->calendar($month, $attendances->keyBy(
            // Uses the official date as the key for the calendar.
            fn (Attendance $record) => $record->date->toDateString())->all());
        $monthlySummary = $this->summary($query, $thisMonth);
        $canGoNext = $month->lt($thisMonth);
        $total = $attendances->count();

        return $counts + compact('month', 'attendances', 'monthlyChart', 'monthlySummary', 'canGoNext', 'total');
    }

    // Ensures a malformed month keeps the parent on the current calendar.
    private function resolveMonth(mixed $value, CarbonImmutable $fallback): CarbonImmutable
    {
        return is_string($value) && preg_match('/^(?!0000)\d{4}-(0[1-9]|1[0-2])$/D', $value)
            ? CarbonImmutable::parse($value.'-01')
            : $fallback;
    }

    // Maps calendar days to their published status and correction marker.
    private function calendar(CarbonImmutable $month, array $records): array
    {
        $today = CarbonImmutable::today();
        $end = $month->addMonth();
        $days = [];

        for ($day = $month; $day->lt($end); $day = $day->addDay()) {
            $key = $day->toDateString();
            $record = $records[$key] ?? null;
            $days[] = [
                'date' => $key,
                'day' => $day->format('j'),
                'status' => $record?->status,
                'corrected' => $record?->corrected_at !== null,
                'weekend' => $day->isWeekend(),
                'future' => $day->gt($today),
            ];
        }

        return $days;
    }

    // Fetches recent monthly counts in SQL even when the calendar shows an older month.
    private function summary(Builder $query, CarbonImmutable $thisMonth): array
    {
        $first = $thisMonth->subMonths(config('kidlink.attendance.parent_history_months') - 1);
        $rows = $query->where('date', '>=', $first->toDateString())->where('date', '<', $thisMonth->addMonth()->toDateString())
            ->selectRaw('substr(cast(date as text), 1, 7) as month, status, count(*) as total')
            ->groupBy('month', 'status')->toBase()->get()->groupBy('month');
        $summary = [];

        for ($month = $first; $month->lte($thisMonth); $month = $month->addMonth()) {
            $totals = $rows->get($month->format('Y-m'), collect())->pluck('total', 'status');
            $summary[] = $this->counts($totals->all()) + [
                'month' => $month->translatedFormat('M Y'),
                'recorded' => (int) $totals->sum(),
            ];
        }

        return $summary;
    }

    // Converts status counts into the calendar's totals and established attendance rate.
    private function counts(array $counts): array
    {
        $present = (int) ($counts[AttendanceStatus::Present->value] ?? 0);
        $late = (int) ($counts[AttendanceStatus::Late->value] ?? 0);
        $absent = (int) ($counts[AttendanceStatus::Absent->value] ?? 0);
        $excused = (int) ($counts[AttendanceStatus::Excused->value] ?? 0);
        $rate = Attendance::rate($present, $late, $absent);

        return compact('present', 'late', 'absent', 'excused', 'rate');
    }
}
