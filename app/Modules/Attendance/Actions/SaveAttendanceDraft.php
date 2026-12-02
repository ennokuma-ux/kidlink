<?php

namespace App\Modules\Attendance\Actions;

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\SchoolYear\CenterSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAttendanceDraft
{
    // Receives the day rules, enrollment roster, center settings and audit writer.
    public function __construct(
        private AttendanceDay $day,
        private AttendanceMarks $marks,
        private EnrollmentPlacement $placement,
        private CenterSettings $settings,
        private RecordAudit $audit,
    ) {}

    // Saves a page of marks only when it was read from the current draft revision.
    public function execute(User $actor, int $sectionId, CarbonImmutable $date, array $input, int $revision): AttendanceSheet
    {
        return DB::transaction(function () use ($actor, $sectionId, $date, $input, $revision): AttendanceSheet {
            [$year, $section] = $this->day->lockSection($actor, $sectionId);
            $sheet = $this->day->find($section, $date);
            if ($sheet !== null) {
                $this->day->requireDraft($sheet);
            }
            if (($sheet?->revision ?? 0) !== $revision) {
                throw ValidationException::withMessages(['revision' => __('hardening.stale_attendance')]);
            }

            $settings = $this->settings->values();
            $this->day->validateDate($year, $date, $settings);
            $ids = array_keys($input);
            $selectedChildren = $this->placement->continuingStudents($year->id, $section->id, $date->toDateString())->whereKey($ids);

            if ($selectedChildren->count() !== count($ids)) {
                throw ValidationException::withMessages(['marks' => __('attendance.errors.roster')]);
            }

            if ($this->marks->recordable($selectedChildren, $date)->count() !== count($ids)) {
                throw ValidationException::withMessages(['marks' => __('attendance.errors.already_recorded')]);
            }

            $changes = $this->changes($input, $settings['attendance_late_cutoff']);
            $created = $sheet === null;
            $sheet ??= AttendanceSheet::create(['school_year_id' => $year->id, 'section_id' => $section->id, 'date' => $date]);
            $this->persist($actor, $sheet, $changes, $created);

            return $sheet;
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Normalizes the selected values and treats a cleared mark as a draft removal.
    private function changes(array $input, string $cutoff): array
    {
        $changes = [];
        foreach ($input as $id => $mark) {
            $status = isset($mark['status']) ? AttendanceStatus::from($mark['status']) : null;
            $changes[$id] = $status === null ? null : $this->marks->values($status, $mark, $cutoff, 'marks.'.$id.'.');
        }

        return $changes;
    }

    // Applies the changes in bulk and records the affected marks before and after saving.
    private function persist(User $actor, AttendanceSheet $sheet, array $changes, bool $created): void
    {
        $existing = $sheet->draftMarks()->whereIn('student_id', array_keys($changes))->get()->keyBy('student_id');
        $before = [];
        $after = [];
        $updates = [];
        $cleared = [];

        foreach ($changes as $id => $change) {
            $original = $existing->get($id)?->getAttributes();
            $previous = $original === null ? null : array_intersect_key($original, array_flip(['status', 'arrival_time', 'reason']));
            if ($previous == $change) {
                continue;
            }

            $before[$id] = $previous;
            $after[$id] = $change;
            if ($change === null) {
                $cleared[] = $id;
            } else {
                $updates[] = $change + ['attendance_sheet_id' => $sheet->id, 'student_id' => $id];
            }
        }

        if ($cleared !== []) {
            $sheet->draftMarks()->whereIn('student_id', $cleared)->delete();
        }
        if ($updates !== []) {
            $sheet->draftMarks()->upsert($updates, ['attendance_sheet_id', 'student_id'], ['status', 'arrival_time', 'reason']);
        }
        if ($created || $updates !== [] || $cleared !== []) {
            if (! $created) {
                $sheet->increment('revision');
            }
            $this->audit->record($actor, AuditAction::AttendanceDraftSaved, AttendanceSheet::class, $sheet->id,
                $created ? null : ['marks' => $before], ['marks' => $after]);
        }
    }
}
