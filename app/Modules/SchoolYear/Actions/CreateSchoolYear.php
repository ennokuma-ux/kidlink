<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\SchoolYear\AssessmentTermDates;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Support\AcademicYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateSchoolYear
{
    // Receives the service that records the new draft.
    public function __construct(private RecordAudit $audit) {}

    // Creates a draft with a canonical label and a non-overlapping date range.
    public function execute(User $actor, array $data): SchoolYear
    {
        if (AcademicYear::normalize($data['label']) !== $data['label']) {
            throw ValidationException::withMessages(['label' => __('school_year.errors.label_format')]);
        }

        if ($data['starts_on'] >= $data['ends_on']) {
            throw ValidationException::withMessages(['ends_on' => __('school_year.errors.date_order')]);
        }

        $terms = AssessmentTermDates::defaults($data['starts_on'], $data['ends_on']);
        if ($terms === []) {
            throw ValidationException::withMessages(['ends_on' => __('eccd_terms.errors.short_year')]);
        }

        return DB::transaction(
            // Creates the year and its default calendar together after checking for overlaps.
            function () use ($actor, $data, $terms): SchoolYear {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('LOCK TABLE school_years IN SHARE ROW EXCLUSIVE MODE');
            }

            if (SchoolYear::query()->where('label', $data['label'])->exists()) {
                throw ValidationException::withMessages(['label' => __('school_year.errors.label_taken')]);
            }

            if (SchoolYear::query()->where('starts_on', '<=', $data['ends_on'])->where('ends_on', '>=', $data['starts_on'])->exists()) {
                throw ValidationException::withMessages(['starts_on' => __('school_year.errors.overlap')]);
            }

            $year = SchoolYear::create($data);
            $year->assessmentTerms()->createMany($terms);
            $this->audit->record($actor, AuditAction::SchoolYearCreated, SchoolYear::class, $year->id, null, $year->attributesToArray());

            return $year;
            }, config('kidlink.school_year.transaction_attempts'));
    }
}
