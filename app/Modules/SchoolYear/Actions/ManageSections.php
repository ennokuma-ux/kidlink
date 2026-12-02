<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageSections
{
    // Receives the enrollment settings and audit services.
    public function __construct(private CenterSettings $settings, private RecordAudit $audit) {}

    // Saves a new or existing section in an editable school year.
    public function save(User $actor, SchoolYear $schoolYear, array $data, ?Section $section = null): void
    {
        // Checks the section constraints and writes its audit entry in the same transaction.
        DB::transaction(function () use ($actor, $schoolYear, $data, $section): void {
            $year = $schoolYear->lockForEdits();
            $current = $section ? $year->sections()->findOrFail($section->id) : $year->sections()->make();
            $data += ['teacher_id' => null, 'session' => null, 'capacity' => null];
            $this->validatePlacement($data);

            if ($year->sections()->where('name', $data['name'])->whereKeyNot($current->exists ? [$current->id] : [])->exists()) {
                throw ValidationException::withMessages(['name' => __('school_year.errors.section_name_taken')]);
            }

            $before = $current->exists ? $current->attributesToArray() : null;
            $current->fill($data)->save();
            $action = $before === null ? AuditAction::SectionCreated : AuditAction::SectionUpdated;
            $this->audit->record($actor, $action, Section::class, $current->id, $before, $current->attributesToArray());
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Deletes a section in an editable year and preserves its prior state in the audit log.
    public function delete(User $actor, SchoolYear $schoolYear, Section $section): void
    {
        // Locks the year before removing the section and appending its audit entry.
        DB::transaction(function () use ($actor, $schoolYear, $section): void {
            $current = $schoolYear->lockForEdits()->sections()->findOrFail($section->id);
            $before = $current->attributesToArray();
            $current->delete();
            $this->audit->record($actor, AuditAction::SectionDeleted, Section::class, $current->id, $before, null);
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
