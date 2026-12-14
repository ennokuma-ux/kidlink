<?php

namespace App\Modules\Attendance\Actions;

use App\Models\User;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class BrowseAttendance
{
    // Receives the day rules, enrollments and legacy history lookup.
    public function __construct(
        private ActiveSchoolYear $activeYear,
        private CenterSettings $settings,
        private AttendanceDay $day,
        private AttendanceMarks $marks,
        private EnrollmentPlacement $placement,
        private AttendanceRecordAccess $records,
    ) {}

    // Prepares the selected section's day and a page of its eligible roster.
    public function day(User $actor, ?int $sectionId, CarbonImmutable $date, string $search): array
    {
        $year = $this->activeYear->get();
        $section = $sectionId === null ? null : Section::query()->findOrFail($sectionId);
        if ($section !== null) {
            Gate::forUser($actor)->authorize('record', [AttendanceSheet::class, $section]);
        }
        if ($year === null) {
            return ['problem' => __('school_year.gate_notice')];
        }
        abort_if($section !== null && (int) $section->school_year_id !== $year->id, 422, __('attendance.errors.section_year'));

        $sections = $year->sections()->where('teacher_id', $actor->id)->orderBy('name')
            ->paginate(config('kidlink.attendance.section_page_size'), pageName: 'sections_page')->withQueryString();
        $section ??= $sections->first();
        if ($section === null) {
            return ['problem' => __('attendance.no_sections')];
        }

        $settings = $this->settings->values();
        $sheet = $this->day->find($section, $date);
        $data = compact('section', 'sections', 'sheet', 'date', 'search', 'settings');
        $data['problem'] = $this->day->dateIssue($year, $date, $settings);

        return $data['problem'] === null && $sheet?->status !== SheetStatus::Submitted
            ? $data + $this->roster($section, $date, $sheet, $search)
            : $data;
    }

    // Counts the full eligible roster and loads only the selected page's children and draft details.
    private function roster(Section $section, CarbonImmutable $date, ?AttendanceSheet $sheet, string $search): array
    {
        $enrolled = $this->placement->continuingStudents($section->school_year_id, $section->id, $date->toDateString());
        $roster = $this->marks->recordable($enrolled, $date);
        $total = (clone $roster)->count();
        $alreadyRecorded = $enrolled->count() - $total;
        $counts = $sheet === null ? collect() : $this->marks->eligible($sheet, $roster)
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->toBase()->pluck('total', 'status');
        $marked = (int) $counts->sum();
        $children = $roster->when($search !== '',
            // Filters the displayed page while keeping totals for the full roster.
            fn (Builder $query) => $this->records->matchingChild($query, $search))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->paginate(config('kidlink.attendance.roster_page_size'))->withQueryString();

        $draftMarks = $sheet?->draftMarks()->whereIn('student_id', $children->modelKeys())->get()->keyBy('student_id') ?? collect();

        return compact('children', 'draftMarks', 'marked', 'total', 'alreadyRecorded', 'counts');
    }

    // Lists a worker's sheet history and unlinked legacy marks for one month.
    public function history(User $worker, CarbonImmutable $month, array $filters = []): array
    {
        $start = $month->toDateString();
        $end = $month->addMonth()->toDateString();
        $matchingRecord =
            // Filters sheet records by the child's age without materializing the roster.
            fn (Builder $rows) => $rows->whereHas('student',
                // Applies the shared birth-date bounds to the record's child.
                fn (Builder $children) => CdwRecordFilters::age($children, $filters['age_group'] ?? null));
        $sheets = AttendanceSheet::query()->where('date', '>=', $start)->where('date', '<', $end)
            ->whereHas('section', fn (Builder $section) => $section->where('teacher_id', $worker->id))
            ->when(isset($filters['section']),
                // Limits sheets to the selected historical section.
                fn (Builder $query) => $query->where('section_id', $filters['section']))
            ->when(isset($filters['age_group']),
                // Keeps sheets containing at least one record in the selected age group.
                fn (Builder $query) => $query->whereHas('records', $matchingRecord))
            ->with('section')->withCount([
                'records',
                'records as pending_count' => fn (Builder $rows) => $rows->whereHas('latestCorrection',
                    fn (Builder $correction) => $correction->pending()),
                'records as corrected_count' => fn (Builder $rows) => $rows->whereNotNull('corrected_at'),
                'records as rejected_count' => fn (Builder $rows) => $rows->whereHas('latestCorrection',
                    fn (Builder $correction) => $correction->where('status', CorrectionStatus::Rejected->value)),
            ])->orderByDesc('date')->orderByDesc('id')->paginate(CdwRecordFilters::pageSize())->withQueryString();

        $legacy = $this->records->legacyFor($worker)->where('date', '>=', $start)->where('date', '<', $end)
            ->when(isset($filters['section']),
                // Matches a legacy mark to the placement in effect on its recorded date.
                fn (Builder $rows) => $rows->where($this->placement->sectionAtDate('attendance.student_id', 'attendance.date'), '=', $filters['section']))
            ->whereHas('student',
                // Applies the age group independently of the record's historical section.
                fn (Builder $children) => CdwRecordFilters::age($children, $filters['age_group'] ?? null))
            ->with(['student', 'latestCorrection'])->orderByDesc('date')->orderByDesc('id')
            ->paginate(CdwRecordFilters::pageSize(), pageName: 'legacy_page')->withQueryString();

        $sections = CdwRecordFilters::sections($worker->id, historical: true);

        return compact('sheets', 'legacy', 'month', 'sections');
    }

    // Lists the locked sheet's published records with their most recent correction states.
    public function submitted(AttendanceSheet $sheet, ?string $ageGroup = null): LengthAwarePaginator
    {
        abort_unless($sheet->status === SheetStatus::Submitted, 404);

        return $sheet->records()->whereHas('student',
            // Applies the age filter to the child on each locked record.
            fn (Builder $children) => CdwRecordFilters::age($children, $ageGroup))
            ->with(['student', 'latestCorrection'])->orderBy('student_id')
            ->paginate(CdwRecordFilters::pageSize())->withQueryString();
    }
}
