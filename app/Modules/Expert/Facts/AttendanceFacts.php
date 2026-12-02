<?php

namespace App\Modules\Expert\Facts;

use App\Models\Attendance;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class AttendanceFacts implements FactProvider
{
    // Loads submitted results on school days, keeping unmarked dates available to break streaks.
    public function load(Collection $enrollments, SchoolYear $year, CarbonImmutable $today): array
    {
        $days = $this->days($year, $today);
        if ($days === []) {
            return [];
        }

        $window = array_slice($days, 0, max(1, config('kidlink.expert.attendance.window_school_days')));
        $columns = ['id', 'student_id', 'date', 'status', 'attendance_sheet_id'];
        $query = Attendance::submitted($year->id)->whereIntegerInRaw('student_id', $enrollments->pluck('student_id'))
            ->orderByDesc('date')->orderByDesc('id');
        $records = (clone $query)->where('date', '>=', end($window))
            ->where('date', '<', $today->addDay()->toDateString())->whereIn(DB::raw('DATE(attendance.date)'), $window)->get($columns)->groupBy('student_id');
        $onLatestDay = $records->filter(
            // Reads older absence marks only for children absent on the latest school day.
            fn (Collection $rows): bool => $rows->first()->date->toDateString() === $days[0]
                && $rows->first()->status === AttendanceStatus::Absent->value
        );
        $absences = $onLatestDay->isEmpty() ? collect() : $query->whereIntegerInRaw('student_id', $onLatestDay->keys())
            ->where('date', '>=', $year->starts_on)->where('date', '<', $today->addDay()->toDateString())->where('status', AttendanceStatus::Absent->value)
            ->get($columns)->groupBy('student_id');

        $output = [];
        foreach ($records as $student => $rows) {
            $output[$student] = $this->facts($window, $rows, $this->streak($days, $absences->get($student, collect())));
        }

        return $output;
    }

    // Walks the school calendar back from today and skips weekends and closures.
    private function days(SchoolYear $year, CarbonImmutable $today): array
    {
        $end = $today->min(CarbonImmutable::parse($year->ends_on));
        $closures = $year->calendarDays()->closures()->where('date', '<=', $end->toDateString())->pluck('date')->flip();
        $days = [];
        for ($day = $end; $day->toDateString() >= $year->starts_on; $day = $day->subDay()) {
            $date = $day->toDateString();
            if ($year->isScheduledWeekday($day) && ! $closures->has($date)) {
                $days[] = $date;
            }
        }

        return $days;
    }

    // Finds the uninterrupted run of absences ending on the latest school day.
    private function streak(array $days, Collection $absences): array
    {
        $byDay = [];
        foreach ($absences as $row) {
            $byDay[$row->date->toDateString()] = $this->mark($row);
        }

        $streak = [];
        foreach ($days as $day) {
            if (! isset($byDay[$day])) {
                break;
            }
            $streak[] = $byDay[$day];
        }

        return $streak;
    }

    // Counts marks and records the exact absence and lateness evidence for each rule.
    private function facts(array $days, Collection $rows, array $streak): FactSet
    {
        $counts = [];
        $marks = [];
        $late = [];
        foreach ($rows as $row) {
            $counts[$row->status] = ($counts[$row->status] ?? 0) + 1;
            $mark = $this->mark($row);
            $marks[$mark['date']] = $mark;
            if ($row->status === AttendanceStatus::Late->value) {
                $late[] = $mark;
            }
        }

        $present = $counts[AttendanceStatus::Present->value] ?? 0;
        $lateCount = count($late);
        $absent = $counts[AttendanceStatus::Absent->value] ?? 0;
        $evidence = ['source' => 'attendance', 'date' => $days[0], 'window_start' => end($days), 'marks' => array_values($marks)];
        $set = new FactSet;
        $set->put('attendance.marked_days', new Fact(count($marks), $evidence, $marks));
        $set->put('attendance.rate', new Fact($present + $lateCount + $absent === 0 ? null : Attendance::rate($present, $lateCount, $absent), $evidence, $marks));
        $set->put('attendance.consecutive_absences', new Fact(count($streak), ['source' => 'attendance', 'date' => $days[0], 'marks' => $streak], $streak === [] ? null : end($streak)));
        $set->put('attendance.late_count', new Fact($lateCount, ['source' => 'attendance', 'date' => $days[0], 'marks' => $late], $late));

        return $set;
    }

    // Captures the official row and sheet identifiers in the evidence snapshot.
    private function mark(Attendance $row): array
    {
        return ['id' => $row->id, 'date' => $row->date->toDateString(), 'status' => $row->status, 'sheet_id' => $row->attendance_sheet_id];
    }
}
