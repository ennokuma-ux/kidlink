<?php

namespace App\Modules\Enrollment\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\Enrollment\EnrollmentRules;
use App\Modules\Enrollment\Enums\Eligibility;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateEnrollment
{
    // Receives the services used to validate placement and record a status change.
    public function __construct(private EnrollmentPlacement $placement, private EnrollChild $enroll, private RecordAudit $audit) {}

    // Applies corrections to the intake and audits status and reason changes atomically.
    public function execute(User $actor, Student $student, Enrollment $enrollment, array $data): void
    {
        DB::transaction(function () use ($actor, $student, $enrollment, $data): void {
            $year = SchoolYear::query()->lockForUpdate()->findOrFail($enrollment->school_year_id);
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            $record = $child->enrollments()->lockForUpdate()->findOrFail($enrollment->id);
            Gate::forUser($actor)->authorize('update', [$record, $child]);
            if ($actor->role === 'teacher' && $year->status !== SchoolYearStatus::Active) {
                throw ValidationException::withMessages(['school_year' => __('enrollment.errors.active_year')]);
            }

            $before = $record->only(['status', 'status_reason']);
            $changes = $this->changes($actor, $year, $record, $data);
            $record->update($changes);
            $after = $record->only(['status', 'status_reason']);

            if ($before !== $after) {
                $this->audit->record($actor, AuditAction::EnrollmentStatusChanged, Enrollment::class, $record->id, $before, $after);
            }

            if ($year->status === SchoolYearStatus::Active) {
                $this->enroll->syncCurrentPlacement($child, $year, $record);
            }
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Validates the effective date and keeps other unspecified intake fields intact.
    private function changes(User $actor, SchoolYear $year, Enrollment $record, array $data): array
    {
        EnrollmentRules::requireDateInYear($year, $data['enrolled_on'] ?? $record->enrolled_on->toDateString());
        EnrollmentRules::requireMatchingAgeGroup($data['age_group'] ?? null, $record->age_months_at_start);
        unset($data['age_group']);

        if (isset($data['status']) && $data['status'] !== $record->status->value) {
            $data['status_reason'] ??= null;
        }

        $effectiveStatus = isset($data['status']) ? EnrollmentStatus::from($data['status']) : $record->status;
        if ($effectiveStatus->requiresReason() && array_key_exists('status_reason', $data) && blank($data['status_reason'])) {
            throw ValidationException::withMessages(['status_reason' => __('enrollment.errors.status_reason')]);
        }

        if ($record->eligibility !== Eligibility::Eligible && filled($record->eligibility_reason)
            && array_key_exists('eligibility_reason', $data) && blank($data['eligibility_reason'])) {
            throw ValidationException::withMessages(['eligibility_reason' => __('enrollment.eligibility_help')]);
        }

        if (array_key_exists('section_id', $data) || array_key_exists('session', $data)) {
            $teacherId = $actor->role === 'teacher' ? $actor->id : null;
            $placement = $data + ['section_id' => $record->section_id];
            $section = $this->placement->section($year, $record->age_months_at_start, $placement, $teacherId, automatic: false);
            $data['section_id'] = $section?->id;
            $data['session'] = $section?->session?->value
                ?? (array_key_exists('session', $data) ? $data['session'] : $record->session?->value);
        }

        if (array_key_exists('past_eccd_experience', $data)) {
            $data['past_eccd_experience'] = array_values(array_filter($data['past_eccd_experience'] ?? [],
                // Keeps intake rows with a specified service.
                fn (array $item) => filled($item['service'] ?? null)));
        }

        if (array_key_exists('status', $data) && $data['status'] === null) {
            unset($data['status']);
        }
        if (array_key_exists('enrolled_on', $data) && $data['enrolled_on'] === null) {
            unset($data['enrolled_on']);
        }

        return $data;
    }
}
