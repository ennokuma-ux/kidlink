<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\DueStatus;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Models\AssessmentTerm;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EccdSchedule
{
    // Receives the school's enrollment lookup and the official instrument reference.
    public function __construct(private EnrollmentPlacement $placements, private EccdReference $reference) {}

    // Paginates placements and loads term completions and referrals for the whole page.
    public function section(Section $section, ?int $page = null): LengthAwarePaginator
    {
        $today = CarbonImmutable::today();
        $year = $section->schoolYear;
        $roster = $this->placements->assessmentRoster($section, $today->toDateString())->with('student')
            ->orderBy('id')->paginate(config('kidlink.eccd.page_size'), page: $page);
        $students = $roster->getCollection()->pluck('student_id');
        $assessments = EccdEvaluation::query()->finalized()->where('school_year_id', $year->id)
            ->whereIn('student_id', $students)->where('tested_on', '<=', $today->toDateString())
            ->where(
                // Includes earlier unlinked results only if the referral is useful to the roster.
                static fn ($query) => $query->whereNotNull('assessment_term_id')->orWhere('needs_referral', true)
            )->orderByDesc('tested_on')->orderByDesc('id')->get()->groupBy('student_id');
        $terms = $year->assessmentTerms;

        return $roster->through(
            // Presents each child's term obligations and latest active-year referral.
            function (Enrollment $enrollment) use ($assessments, $terms, $today): array {
                $results = $assessments->get($enrollment->student_id, collect());
                $student = $enrollment->student;
                $born = $student->date_of_birth;
                $instrument = $born === null || $today->lt($born)
                    ? null : $this->reference->forAge(AssessmentAge::between($born, $today)->totalMonths())?->code;

                return [
                    'student' => $student,
                    'instrument' => $instrument,
                    'terms' => $this->schedule($enrollment, $terms, $results, $today),
                    'referral' => $results->firstWhere('needs_referral', true),
                ];
            }
        );
    }

    // Calculates the same numbered term statuses for a CDW's page of children or one child.
    public function forStudents(Collection $students, ?SchoolYear $year): array
    {
        if ($year === null || $students->isEmpty()) {
            return [];
        }

        $students->loadMissing('currentEnrollment');
        $today = CarbonImmutable::today();
        $terms = $year->assessmentTerms;
        $completions = $this->completions($year, $students->pluck('id'), $today);
        $statuses = [];
        foreach ($students as $student) {
            $statuses[$student->id] = $this->schedule(
                $student->currentEnrollment, $terms, $completions->get($student->id, collect()), $today
            );
        }

        return $statuses;
    }

    // Loads only published assessments linked to terms in the school year.
    public function completions(SchoolYear $year, Collection $studentIds, CarbonImmutable $today): Collection
    {
        return EccdEvaluation::query()->finalized()->where('school_year_id', $year->id)
            ->whereIn('student_id', $studentIds)->whereNotNull('assessment_term_id')
            ->where('tested_on', '<=', $today->toDateString())->get(['student_id', 'assessment_term_id'])->groupBy('student_id');
    }

    // Classifies each term using its inclusive start and end dates and finalized assessments.
    public function schedule(?Enrollment $enrollment, Collection $terms, Collection $evaluations, CarbonImmutable $today): array
    {
        $completed = $evaluations->keyBy('assessment_term_id');
        $entries = [];
        foreach ($terms as $term) {
            $status = $completed->has($term->id) ? DueStatus::Done : $this->outstanding($enrollment, $term, $today);
            $entries[] = ['term' => $term, 'status' => $status, 'dueBy' => $term->ends_on];
        }

        return $entries;
    }

    // Marks only applicable terms due from opening through their deadline.
    private function outstanding(?Enrollment $enrollment, AssessmentTerm $term, CarbonImmutable $today): DueStatus
    {
        return match (true) {
            $enrollment?->status !== EnrollmentStatus::Continuing || $enrollment->enrolled_on->gt($term->ends_on) => DueStatus::NotEnrolled,
            $today->lt($term->starts_on) || $today->lt($enrollment->enrolled_on) => DueStatus::NotYetOpen,
            $today->gt($term->ends_on) => DueStatus::Overdue,
            default => DueStatus::Due,
        };
    }
}
