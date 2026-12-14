<?php

namespace App\Modules\Attendance\Actions;

use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\SchoolYear\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class DashboardAttendance
{
    // Counts present and late marks against all recorded marks on today's submitted sheets.
    public function today(?int $yearId): array
    {
        $date = CarbonImmutable::today();
        $totals = $this->recorded($yearId, $date, $date)->toBase()->first();

        return ['attended' => (int) $totals->attended, 'recorded' => (int) $totals->recorded];
    }

    // Groups published attendance by section for the current week up to today.
    public function week(?int $yearId): Collection
    {
        $date = CarbonImmutable::today();

        return $this->recorded($yearId, $date->startOfWeek(CarbonImmutable::MONDAY), $date)
            ->addSelect('sections.id', 'sections.name', 'sections.age_min_months', 'sections.age_max_months')
            ->groupBy('sections.id', 'sections.name', 'sections.age_min_months', 'sections.age_max_months')
            ->orderBy('sections.name')->orderBy('sections.id')->limit(config('kidlink.dashboard.weekly_sections'))
            ->get();
    }

    // Reads the latest pending requests with the child and original classroom.
    public function recentCorrections(): Collection
    {
        return AttendanceCorrection::pending()->with(['attendance.student', 'attendance.sheet.section'])
            ->latest()->orderByDesc('id')->limit(config('kidlink.dashboard.recent_corrections'))->get();
    }

    // Aggregates only official records within the selected year's submitted sheets.
    private function recorded(?int $yearId, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        $sheets = AttendanceSheet::submitted()->where('school_year_id', $yearId)
            ->where('date', '>=', $start->toDateString())->where('date', '<', $end->addDay()->toDateString())->select('id', 'section_id');

        return Section::query()->joinSub($sheets, 'sheets', 'sheets.section_id', '=', 'sections.id')
            ->join('attendance', 'attendance.attendance_sheet_id', '=', 'sheets.id')
            ->selectRaw('COUNT(*) AS recorded, SUM(CASE WHEN attendance.status IN (?, ?) THEN 1 ELSE 0 END) AS attended', [
                AttendanceStatus::Present->value, AttendanceStatus::Late->value,
            ]);
    }
}
