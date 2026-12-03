<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Models\AssessmentTerm;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Pagination\LengthAwarePaginator;

class EccdTermEvaluations
{
    // Pages the continuing enrollments missing a finalized evaluation in each applicable term.
    public function missing(SchoolYear $year): LengthAwarePaginator
    {
        return Enrollment::query()->where('enrollments.school_year_id', $year->id)
            ->where('enrollments.status', EnrollmentStatus::Continuing)
            ->whereHas('student', $this->activeStudent(...))
            ->join('assessment_terms', 'assessment_terms.school_year_id', '=', 'enrollments.school_year_id')
            ->whereColumn('enrollments.enrolled_on', '<=', 'assessment_terms.ends_on')
            ->whereNotExists(EccdEvaluation::query()->finalized()
                ->whereColumn('eccd_evaluations.student_id', 'enrollments.student_id')
                ->whereColumn('eccd_evaluations.assessment_term_id', 'assessment_terms.id')->toBase())
            ->with(['student', 'section'])->orderBy('assessment_terms.number')->orderBy('enrollments.id')
            ->paginate(config('kidlink.school_year.page_size'), [
                'enrollments.*', 'assessment_terms.number as term_number', 'assessment_terms.ends_on as term_due',
            ], pageName: 'missing_eccd_page')->withQueryString()->fragment('unfinished-work');
    }

    // Detects term date changes that would place an existing assessment before opening or enrollment after closing.
    public function conflicts(AssessmentTerm $term, string $start, string $end): bool
    {
        return EccdEvaluation::query()->where('assessment_term_id', $term->id)->where(
            // Checks both the test date and the enrollment attached when the assessment was recorded.
            static fn (Builder $evaluations): Builder => $evaluations->where('tested_on', '<', $start)->orWhereExists(
                // Detects a linked enrollment that would start after the term's proposed end.
                static fn (Query $enrollment): Query => $enrollment->from('enrollments')
                    ->whereColumn('enrollments.id', 'eccd_evaluations.enrollment_id')->where('enrolled_on', '>', $end)
            )
        )->exists();
    }

    // Restricts the closure warning to active children.
    private function activeStudent(Builder $students): Builder
    {
        return $students->where('is_active', true);
    }
}
