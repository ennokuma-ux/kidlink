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

class AttendanceReports
{
    // Receives the section history lookup and center information for the printed header.
    public function __construct(
        private AttendanceRecordAccess $records,
        private CenterSettings $settings,
        private ActiveSchoolYear $activeYear,
        private AttendanceDay $day,
    ) {}

    // Loads the calendar day's submitted sheet and a page of the section's attendance rows.
    public function daily(int|ReportGroup|null $group, CarbonImmutable $date): array
    {
        $data = $this->selection($group);
        $section = $data['section'];
        $sheet = $section === null ? null : $this->day->find($section, $date);
        $sheet = $sheet?->status === SheetStatus::Submitted ? $sheet->load('submitter') : null;
        $rows = $this->during($section, $date, $date->addDay())
            ->with('student')->orderBy('student_id')->orderBy('id')
            ->paginate(config('kidlink.attendance.report_page_size'))->withQueryString();

        return $data + compact('date', 'rows', 'sheet');
    }

    // Aggregates the section and per-child monthly totals from the same recorded rows.
    public function monthly(int|ReportGroup|null $group, CarbonImmutable $month): array
    {
        $data = $this->selection($group) + ['month' => $month];
        $rows = $this->during($data['section'], $month, $month->addMonth());
        $data['totals'] = $this->counts((clone $rows)->toBase());
        $children = $rows->toBase()->join('students', 'students.id', '=', 'attendance.student_id')
            ->select('students.id', 'students.first_name', 'students.last_name', 'students.full_name')
            ->groupBy('students.id', 'students.first_name', 'students.last_name', 'students.full_name')
            ->orderBy('students.last_name')->orderBy('students.first_name')->orderBy('students.id');
        $this->addTotals($children);
        $data['children'] = $children->paginate(config('kidlink.attendance.report_page_size'))->withQueryString();
        if ($data['section'] !== null) {
            $data['rate'] = $this->rate($data['totals']);
            $data['children']->through(
                // Adds the published attendance rate to each child in the current page.
                fn (object $row): object => (object) ((array) $row + ['rate' => $this->rate($row)]));
        }

        return $data;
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
