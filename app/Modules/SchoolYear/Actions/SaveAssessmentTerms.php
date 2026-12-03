<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Eccd\Services\EccdTermEvaluations;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAssessmentTerms
{
    // Receives the audit recorder and the assessment history check.
    public function __construct(private RecordAudit $audit, private EccdTermEvaluations $assessments) {}

    // Saves the term dates under the same year lock used to start evaluations.
    public function execute(User $actor, SchoolYear $schoolYear, array $data): void
    {
        DB::transaction(
            // Preserves term identities, checks linked assessments, and records the before and after values.
            function () use ($actor, $schoolYear, $data): void {
                $year = $schoolYear->lockForEdits();
                $terms = $year->assessmentTerms()->get()->keyBy('number');
                $before = $terms->values()->toArray();

                foreach ($data as $index => $attributes) {
                    $number = $index + 1;
                    $term = $terms->get($number);
                    if ($term !== null && $this->assessments->conflicts($term, $attributes['starts_on'], $attributes['ends_on'])) {
                        throw ValidationException::withMessages(["terms.$index.starts_on" => __('eccd_terms.errors.linked_assessments')]);
                    }

                    $year->assessmentTerms()->updateOrCreate(['number' => $number], $attributes + ['name' => null]);
                }

                $after = $year->assessmentTerms()->get()->toArray();
                if ($before !== $after) {
                    $this->audit->record($actor, AuditAction::AssessmentTermsUpdated, SchoolYear::class, $year->id, ['terms' => $before], ['terms' => $after]);
                }
            }, config('kidlink.school_year.transaction_attempts')
        );
    }
}
