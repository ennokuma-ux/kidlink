<?php

namespace App\Modules\Attendance\Actions;

use App\Models\User;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AttendanceDay
{
    // Receives the same active-year lookup used by the recording middleware.
    public function __construct(private ActiveSchoolYear $activeYear) {}

    // Locks the active calendar against edits and serializes writes within the selected section.
    public function lockSection(User $actor, int $sectionId): array
    {
        $activeYear = $this->activeYear->get();
        $year = $activeYear ? SchoolYear::query()->sharedLock()->find($activeYear->id) : null;

        if ($year?->status !== SchoolYearStatus::Active) {
            throw ValidationException::withMessages(['date' => __('school_year.gate_notice')]);
        }

        $section = Section::query()->lockForUpdate()->findOrFail($sectionId);
        Gate::forUser($actor)->authorize('record', [AttendanceSheet::class, $section]);

        if ((int) $section->school_year_id !== $year->id) {
            throw ValidationException::withMessages(['section_id' => __('attendance.errors.section_year')]);
        }

        return [$year, $section];
    }

    // Finds the saved sheet for a section and day using the section and date index.
    public function find(Section $section, CarbonImmutable $date): ?AttendanceSheet
    {
        return AttendanceSheet::query()->where('section_id', $section->id)
            ->where('date', '>=', $date->toDateString())
            ->where('date', '<', $date->addDay()->toDateString())->first();
    }

    // Refuses all attempts to reopen or publish a locked sheet.
    public function requireDraft(AttendanceSheet $sheet): void
    {
        abort_if($sheet->status !== SheetStatus::Draft, 409, __('attendance.errors.locked'));
    }

    // Returns the reason a day cannot be recorded, using the center's local time and calendar.
    public function dateIssue(SchoolYear $year, CarbonImmutable $date, array $settings): ?string
    {
        $today = CarbonImmutable::today();
        $graceDays = (int) $settings['attendance_grace_days'];

        return match (true) {
            $date->gt($today) => __('attendance.errors.future'),
            ! $year->containsDate($date->toDateString()) => __('attendance.errors.outside_year'),
            $date->lt($today->subDays($graceDays)) => __('attendance.errors.grace', ['days' => $graceDays]),
            ! $year->isSchoolDay($date) => __('attendance.errors.school_day'),
            default => null,
        };
    }

    // Turns a date restriction into a field error on a recording request.
    public function validateDate(SchoolYear $year, CarbonImmutable $date, array $settings): void
    {
        if ($message = $this->dateIssue($year, $date, $settings)) {
            throw ValidationException::withMessages(['date' => $message]);
        }
    }
}
