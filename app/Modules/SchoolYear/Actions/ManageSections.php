<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Enrollment\Actions\PlaceUnassignedEnrollments;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ManageSections
{
    // Uses center settings, enrollment placement, and the shared audit writer.
    public function __construct(
        private CenterSettings $settings,
        private RecordAudit $audit,
        private EnrollmentPlacement $placement,
        private PlaceUnassignedEnrollments $unplaced,
    ) {}

    // Saves a new or existing section in an editable school year.
    public function save(User $actor, SchoolYear $schoolYear, array $data, ?Section $section = null): int
    {
        return DB::transaction(function () use ($actor, $schoolYear, $data, $section): int {
            $year = $schoolYear->lockForEdits();
            $current = $section ? $year->sections()->findOrFail($section->id) : $year->sections()->make();
            $placeMatching = $section === null && ($data['place_matching'] ?? false);
            unset($data['place_matching']);
            $data += ['teacher_id' => null, 'session' => null, 'capacity' => null];
            $this->validatePlacement($data);
            if ($placeMatching && $data['teacher_id'] === null) {
                throw ValidationException::withMessages(['teacher_id' => __('hardening.placement_needs_cdw')]);
            }

            if ($year->sections()->where('name', $data['name'])->whereKeyNot($current->exists ? [$current->id] : [])->exists()) {
                throw ValidationException::withMessages(['name' => __('school_year.errors.section_name_taken')]);
            }

            $before = $current->exists ? $current->attributesToArray() : null;
            $current->fill($data)->save();
            $after = $current->attributesToArray();
            if ($before !== null && $current->wasChanged('teacher_id')) {
                $after['enrolled_children_reassigned'] = $this->placement->syncSectionTeacher($current);
            }
            $action = $before === null ? AuditAction::SectionCreated : AuditAction::SectionUpdated;
            $this->audit->record($actor, $action, Section::class, $current->id, $before, $after);

            return $placeMatching ? $this->unplaced->placeMatching($actor, $year, $current) : 0;
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Deletes a section in an editable year and preserves its prior state in the audit log.
    public function delete(User $actor, SchoolYear $schoolYear, Section $section): void
    {
        DB::transaction(function () use ($actor, $schoolYear, $section): void {
            $current = $schoolYear->lockForEdits()->sections()->findOrFail($section->id);
            if ($current->enrollments()->exists() || $current->attendanceSheets()->exists() || $current->evaluations()->exists()) {
                throw ValidationException::withMessages(['section' => __('hardening.section_has_records')]);
            }
            $before = $current->attributesToArray();
            $current->delete();
            $this->audit->record($actor, AuditAction::SectionDeleted, Section::class, $current->id, $before, null);
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Updates assigned class audio and audits both values in the same transaction.
    public function updateAudio(User $actor, Section $section, array $data): void
    {
        // Checks section ownership again after locking the year and section.
        DB::transaction(function () use ($actor, $section, $data): void {
            $year = $section->schoolYear->lockForEdits();
            $current = $year->sections()->lockForUpdate()->findOrFail($section->id);
            Gate::forUser($actor)->authorize('manageSectionAudio', [SchoolYear::class, $current]);
            $before = $current->only(array_keys($data));
            $current->fill($data);

            if ($current->isDirty()) {
                $current->save();
                $this->audit->record($actor, AuditAction::SectionUpdated, Section::class, $current->id, $before, $current->only(array_keys($data)));
            }
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Checks the age range and locks the assigned CDW while verifying eligibility.
    private function validatePlacement(array $data): void
    {
        $settings = $this->settings->values(lock: true);
        $min = $settings['enrollment_age_min_months'];
        $max = $settings['enrollment_age_max_months'];

        if ($data['age_min_months'] < $min || $data['age_max_months'] > $max || $data['age_min_months'] > $data['age_max_months']) {
            throw ValidationException::withMessages([
                'age_min_months' => __('school_year.errors.section_age', ['min' => $min, 'max' => $max]),
            ]);
        }

        if ($data['teacher_id'] !== null && ! User::activeChildDevelopmentWorkers()->lockForUpdate()->find($data['teacher_id'], ['id'])) {
            throw ValidationException::withMessages(['teacher_id' => __('school_year.errors.active_cdw')]);
        }
    }
}
