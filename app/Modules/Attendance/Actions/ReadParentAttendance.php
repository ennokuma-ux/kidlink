<?php

namespace App\Modules\Attendance\Actions;

use App\Models\Attendance;
use App\Models\Student;
use App\Modules\Attendance\Enums\AttendanceStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class ReadParentAttendance
{
    // Summarizes today's mark, the current month and the most recent published records.
    public function dashboard(Student $child): array
    {
        $today = CarbonImmutable::today();
        $query = Attendance::submitted()->where('student_id', $child->id);
        $throughToday = $query->where('date', '<', $today->addDay()->toDateString());
        $status = (clone $throughToday)->where('date', '>=', $today->toDateString())->value('status');
        $counts = (clone $throughToday)->where('date', '>=', $today->startOfMonth()->toDateString())
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $recent = $throughToday->orderByDesc('date')->orderByDesc('id')
            ->limit(config('kidlink.parent.recent_attendance'))->get(['date', 'status', 'arrival_time', 'corrected_at']);

        return $this->counts($counts->all()) + [
            'status' => $status === null ? null : AttendanceStatus::from($status),
            'total' => (int) $counts->sum(),
            'recent' => $recent,
        ];
    }

    // Builds the selected child's daily attendance and recent monthly totals.
    public function execute(Student $child, mixed $requestedMonth): array
    {
        $thisMonth = CarbonImmutable::today()->startOfMonth();
        $month = $this->resolveMonth($requestedMonth, $thisMonth);
        $query = Attendance::submitted()->where('student_id', $child->id);
        $attendances = (clone $query)->where('date', '>=', $month->toDateString())
            ->where('date', '<', $month->addMonth()->toDateString())
            ->orderByDesc('date')->orderByDesc('id')->get(['date', 'status', 'corrected_at']);

        $counts = $this->counts($attendances->countBy('status')->all());
        $monthlySummary = $this->summary($query, $thisMonth);
        $canGoNext = $month->lt($thisMonth);
        $total = $attendances->count();

        return $counts + compact('month', 'attendances', 'monthlySummary', 'canGoNext', 'total');
    }

    // Ensures a malformed month keeps the parent on the current calendar.
    private function resolveMonth(mixed $value, CarbonImmutable $fallback): CarbonImmutable
    {
        return is_string($value) && preg_match('/^(?!0000)\d{4}-(0[1-9]|1[0-2])$/D', $value)
            ? CarbonImmutable::parse($value.'-01')
            : $fallback;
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
