<?php

namespace App\Modules\Attendance\Actions;

use App\Models\Attendance;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Enums\ReportGroup;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class AttendanceReports
{
    // Receives the section history lookup and center information for the printed header.
    public function __construct(
        private AttendanceRecordAccess $records,
        private CenterSettings $settings,
        private ActiveSchoolYear $activeYear,
        private AttendanceDay $day,
    ) {}

    // Loads the submitted sheet and the calendar day's attendance rows for viewing or printing.
    public function daily(int|ReportGroup|null $group, CarbonImmutable $date, bool $print = false): array
    {
        $data = $this->selection($group);
        $section = $data['section'];
        $sheet = $section === null ? null : $this->day->find($section, $date);
        $sheet = $sheet?->status === SheetStatus::Submitted ? $sheet->load('submitter') : null;
        $query = $this->during($section, $date, $date->addDay())
            ->with('student')->orderBy('student_id')->orderBy('id');
        $rows = $this->reportRows($query, $print);

        return $data + compact('date', 'rows', 'sheet', 'print');
    }

    // Aggregates the section and per-child monthly totals from the same recorded rows.
    public function monthly(int|ReportGroup|null $group, CarbonImmutable $month, bool $print = false): array
    {
        $data = $this->selection($group) + compact('month', 'print');
        $rows = $this->during($data['section'], $month, $month->addMonth());
        $data['totals'] = $this->counts((clone $rows)->toBase());
        $children = $rows->toBase()->join('students', 'students.id', '=', 'attendance.student_id')
            ->select('students.id', 'students.first_name', 'students.last_name', 'students.full_name')
            ->groupBy('students.id', 'students.first_name', 'students.last_name', 'students.full_name')
            ->orderBy('students.last_name')->orderBy('students.first_name')->orderBy('students.id');
        $this->addTotals($children);
        $data['children'] = $this->reportRows($children, $print);
        if ($data['section'] !== null) {
            $data['rate'] = $this->rate($data['totals']);
            foreach ($data['children'] as $child) {
                $child->rate = $this->rate($child);
            }
        }

        return $data;
    }

    // Caps printed rows in SQL and paginates the interactive report.
    private function reportRows(Builder|QueryBuilder $query, bool $print): Collection|LengthAwarePaginator
    {
        return $print
            ? $query->limit(max(0, config('kidlink.attendance.print_row_limit')))->get()
            : $query->paginate(config('kidlink.attendance.report_page_size'))->withQueryString();
    }

    // Builds a section picker and resolves the named group for unplaced historical marks.
    private function selection(int|ReportGroup|null $group): array
    {
        $sections = Section::query()->with('schoolYear')->orderByDesc('school_year_id')->orderBy('name')
            ->paginate(config('kidlink.attendance.section_page_size'), pageName: 'sections_page')->withQueryString();
        $section = match (true) {
            $group === ReportGroup::Unplaced => null,
            $group === null => $this->activeYear->get()?->sections()->with('schoolYear')->orderBy('name')->first() ?? $sections->first(),
            default => Section::query()->with(['schoolYear', 'teacher'])->findOrFail($group),
        };
        $section?->loadMissing('teacher');
        $settings = $this->settings->values();
        $selection = $section?->id ?? ReportGroup::Unplaced->value;

        return compact('sections', 'section', 'selection', 'settings');
    }

    // Restricts report queries to a date range with an exclusive end.
    private function during(?Section $section, CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        $rows = $section === null ? $this->records->unplaced() : $this->records->forSection($section);

        return $rows->where('attendance.date', '>=', $from->toDateString())
            ->where('attendance.date', '<', $until->toDateString());
    }

    // Applies the shared attendance rate to the report's SQL totals.
    private function rate(object $totals): int
    {
        return Attendance::rate((int) $totals->present, (int) $totals->late, (int) $totals->absent);
    }

    // Returns section-wide totals using the same status columns as the child rows.
    private function counts(\Illuminate\Database\Query\Builder $rows): object
    {
        $this->addTotals($rows);

        return $rows->first();
    }

    // Adds a SQL count for each recorded status.
    private function addTotals(\Illuminate\Database\Query\Builder $rows): void
    {
        foreach (AttendanceStatus::cases() as $status) {
            $column = strtolower($status->value);
            $rows->selectRaw("COUNT(CASE WHEN attendance.status = ? THEN 1 END) AS {$column}", [$status->value]);
        }

        $rows->selectRaw('COUNT(*) AS recorded');
    }
}
