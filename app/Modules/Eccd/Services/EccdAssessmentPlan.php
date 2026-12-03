<?php

namespace App\Modules\Eccd\Services;

use App\Models\Student;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\SchoolYear\Models\AssessmentTerm;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class EccdAssessmentPlan
{
    // Receives the instrument reference, school year rules, and enrollment lookup.
    public function __construct(private EccdReference $reference, private EccdSchoolYear $years, private EnrollmentPlacement $placements) {}

    // Previews the assessment without creating a draft or prefilled responses.
    public function preview(Student $student, CarbonImmutable $date, ?SchoolYear $year, ?int $termId = null): array
    {
        try {
            return ['plan' => $this->forDate($student, $date, $year, $termId), 'planError' => null];
        } catch (ValidationException $exception) {
            return ['plan' => null, 'planError' => $exception->getMessage()];
        }
    }

    // Determines the target term and selects the official booklet using the actual test date.
    public function forDate(Student $student, CarbonImmutable $date, ?SchoolYear $year, ?int $termId = null): array
    {
        $this->years->validateDate($date, $year);

        if ($student->date_of_birth === null || $date->lt($student->date_of_birth)) {
            throw ValidationException::withMessages(['tested_on' => __('eccd_checklist.errors.birth_date')]);
        }

        $age = AssessmentAge::between($student->date_of_birth, $date);
        $months = $age->totalMonths();
        $booklet = $this->reference->forAge($months);

        if ($booklet === null) {
            throw ValidationException::withMessages(['tested_on' => __('eccd_checklist.errors.age')]);
        }

        $window = EccdWindow::at($booklet, $months);
        $term = $this->term($student, $date, $year, $termId);
        $enrollment = $this->placements->assessmentEnrollment($student, $year, $date->toDateString());

        return [
            'booklet' => $booklet,
            'age' => $age,
            'window' => $window,
            'sequence' => $window?->sequence ?? $term->number,
            'term' => $term,
            'enrollment' => $enrollment,
            'recheck' => $this->isRecheck($student->id, $term, $window?->minMonths),
            'canStartAtOptional' => $booklet->code === Instrument::RecordOne && $months >= config('kidlink.eccd.optional_start_min_months'),
        ];
    }

    // Checks whether an earlier term already has a finalized Record 1 result in this window.
    public function isRecheck(int $studentId, ?AssessmentTerm $term, ?int $windowStart): bool
    {
        return $term !== null && $windowStart !== null
            && EccdEvaluation::query()->finalized()->where('student_id', $studentId)
                ->where('instrument', Instrument::RecordOne)->where('window_min_months', $windowStart)
                ->where(
                    // Supports older unlinked history as well as earlier explicitly assigned terms.
                    fn ($query) => $query->whereHas('term', $this->earlierTerm($term))
                        ->orWhere(
                            // Uses the original test date to place unlinked history before this term.
                            fn ($legacy) => $legacy->whereNull('assessment_term_id')->where('tested_on', '<', $term->starts_on->toDateString())
                        )
                )->exists();
    }

    // Builds the comparison for terms that precede the one being assessed.
    private function earlierTerm(AssessmentTerm $term): \Closure
    {
        // Uses the actual start date so earlier school years also qualify.
        return static fn ($terms) => $terms->where('starts_on', '<', $term->starts_on->toDateString());
    }

    // Uses the term containing the test date by default and accepts an explicitly assigned overdue term.
    private function term(Student $student, CarbonImmutable $date, SchoolYear $year, ?int $termId): AssessmentTerm
    {
        $testDate = $date->toDateString();
        $terms = $year->assessmentTerms()->where('starts_on', '<=', $testDate);
        $term = $termId === null ? $terms->where('ends_on', '>=', $testDate)->first() : $terms->find($termId);
        $enrollment = $student->enrollments()->where('school_year_id', $year->id)->first();

        if ($term === null || ($enrollment !== null && ($enrollment->enrolled_on->gt($date) || $enrollment->enrolled_on->gt($term->ends_on)))) {
            throw ValidationException::withMessages(['tested_on' => __('eccd_terms.errors.test_term')]);
        }

        if (EccdEvaluation::query()->where('student_id', $student->id)->where('assessment_term_id', $term->id)->exists()) {
            throw ValidationException::withMessages(['tested_on' => __('eccd_terms.errors.term_taken')]);
        }

        return $term;
    }
}
