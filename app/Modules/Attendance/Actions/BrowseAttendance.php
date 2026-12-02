<?php

namespace App\Modules\Attendance\Actions;

use App\Models\User;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Enrollment\EnrollmentPlacement;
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
        $marked = $sheet === null ? 0 : $this->marks->eligible($sheet, $roster)->count();
        $children = $roster->when($search !== '', fn (Builder $query) => $this->records->matchingChild($query, $search))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->paginate(config('kidlink.attendance.roster_page_size'))->withQueryString();

        $draftMarks = $sheet?->draftMarks()->whereIn('student_id', $children->modelKeys())->get()->keyBy('student_id') ?? collect();

        return compact('children', 'draftMarks', 'marked', 'total', 'alreadyRecorded');
    }

    // Lists a worker's sheet history and unlinked legacy marks for one month.
    public function history(User $worker, CarbonImmutable $month): array
    {
        $start = $month->toDateString();
        $end = $month->addMonth()->toDateString();
        $sheets = AttendanceSheet::query()->where('date', '>=', $start)->where('date', '<', $end)
            ->whereHas('section', fn (Builder $section) => $section->where('teacher_id', $worker->id))
            ->with('section')->withCount([
                'records',
                'records as pending_count' => fn (Builder $rows) => $rows->whereHas('latestCorrection',
                    fn (Builder $correction) => $correction->pending()),
                'records as corrected_count' => fn (Builder $rows) => $rows->whereNotNull('corrected_at'),
                'records as rejected_count' => fn (Builder $rows) => $rows->whereHas('latestCorrection',
                    fn (Builder $correction) => $correction->where('status', CorrectionStatus::Rejected->value)),
            ])->orderByDesc('date')->orderByDesc('id')->paginate(config('kidlink.attendance.history_page_size'))->withQueryString();

        $legacy = $this->records->legacyFor($worker)->where('date', '>=', $start)->where('date', '<', $end)
            ->with(['student', 'latestCorrection'])->orderByDesc('date')->orderByDesc('id')
            ->paginate(config('kidlink.attendance.history_page_size'), pageName: 'legacy_page')->withQueryString();

        return compact('sheets', 'legacy', 'month');
    }

    // Lists the locked sheet's published records with their most recent correction states.
    public function submitted(AttendanceSheet $sheet): LengthAwarePaginator
    {
        abort_unless($sheet->status === SheetStatus::Submitted, 404);

        return $sheet->records()->with(['student', 'latestCorrection'])->orderBy('student_id')
            ->paginate(config('kidlink.attendance.roster_page_size'));
    }
}
