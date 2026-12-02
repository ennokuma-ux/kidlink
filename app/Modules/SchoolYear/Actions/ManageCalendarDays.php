<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\SchoolYear\Models\SchoolCalendarDay;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageCalendarDays
{
    // Receives the service that records calendar changes.
    public function __construct(private RecordAudit $audit) {}

    // Saves a new or existing calendar exception within an editable school year.
    public function save(User $actor, SchoolYear $schoolYear, array $data, ?SchoolCalendarDay $day = null): void
    {
        // Locks the year while validating and recording the calendar change.
        DB::transaction(function () use ($actor, $schoolYear, $data, $day): void {
            $year = $schoolYear->lockForEdits();
            $current = $day ? $year->calendarDays()->findOrFail($day->id) : $year->calendarDays()->make(['created_by' => $actor->id]);

            if (! $year->containsDate($data['date'])) {
                throw ValidationException::withMessages(['date' => __('school_year.errors.calendar_date')]);
            }

            if ($year->calendarDays()->where('date', $data['date'])->where('title', $data['title'])
                ->whereKeyNot($current->exists ? [$current->id] : [])->exists()) {
                throw ValidationException::withMessages(['title' => __('school_year.errors.calendar_title_taken')]);
            }

            $before = $current->exists ? $current->attributesToArray() : null;
            $current->fill($data)->save();
            $action = $before === null ? AuditAction::CalendarDayCreated : AuditAction::CalendarDayUpdated;
            $this->audit->record($actor, $action, SchoolCalendarDay::class, $current->id, $before, $current->attributesToArray());
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Deletes a calendar exception in an editable year and records its prior state.
    public function delete(User $actor, SchoolYear $schoolYear, SchoolCalendarDay $day): void
    {
        // Locks the year before removing the exception and appending its audit entry.
        DB::transaction(function () use ($actor, $schoolYear, $day): void {
            $current = $schoolYear->lockForEdits()->calendarDays()->findOrFail($day->id);
            $before = $current->attributesToArray();
            $current->delete();
            $this->audit->record($actor, AuditAction::CalendarDayDeleted, SchoolCalendarDay::class, $current->id, $before, null);
        }, config('kidlink.school_year.transaction_attempts'));
    }
}
