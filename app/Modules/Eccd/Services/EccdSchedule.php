<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\DueStatus;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdInstrument;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EccdSchedule
{
    // Receives the verified assessment schedules and the school's roster lookup.
    public function __construct(private EccdReference $reference, private EnrollmentPlacement $placements) {}

    // Paginates the continuing enrollments and reads their finalized history in one query.
    public function section(Section $section, ?int $page = null): LengthAwarePaginator
    {
        $today = CarbonImmutable::today();
        $roster = $this->placements->assessmentRoster($section, $today->toDateString())->with('student')
            ->orderBy('id')->paginate(config('kidlink.eccd.page_size'), page: $page);
        $assessments = EccdEvaluation::query()->finalized()
            ->whereIn('student_id', $roster->getCollection()->pluck('student_id'))
            ->where('tested_on', '<', $today->addDay()->toDateString())
            ->orderByDesc('tested_on')->orderByDesc('id')->get()->groupBy('student_id');

        return $roster->through(
            // Attaches the due date and any active-year referral without querying individual children.
            function (Enrollment $enrollment) use ($assessments, $section, $today): array {
                $evaluations = $assessments->get($enrollment->student_id, collect());

                return $this->schedule($enrollment, $evaluations, $today) + [
                    'student' => $enrollment->student,
                    'referral' => $evaluations->where('school_year_id', $section->school_year_id)->firstWhere('needs_referral', true),
                ];
            });
    }

    // Determines the current checklist obligation using age and finalized evaluations.
    public function schedule(Enrollment $enrollment, Collection $evaluations, CarbonImmutable $today): array
    {
        $born = $enrollment->student->date_of_birth;
        if ($born === null || $today->lt($born)) {
            return $this->entry(DueStatus::MissingBirthDate);
        }

        $age = AssessmentAge::between($born, $today)->totalMonths();
        $booklet = $this->reference->forAge($age);
        if ($booklet === null) {
            return $this->entry(DueStatus::OutsideAge);
        }

        $assessments = $evaluations->where('instrument', $booklet->code);
        $enrolledOn = CarbonImmutable::instance($enrollment->enrolled_on);
        $window = EccdWindow::at($booklet, $age);

        $birthday = CarbonImmutable::instance($born);
        if ($window !== null) {
            return $this->recordOne($booklet, $window, $assessments, $birthday, $enrolledOn);
        }

        $entry = $this->recordTwo($booklet, $assessments, $birthday, $enrolledOn, $today);
        $infantBooklet = $this->reference->booklet(Instrument::RecordOne);
        $infantAssessments = $evaluations->where('instrument', Instrument::RecordOne);
        $missed = $this->missedWindows($infantBooklet, count($infantBooklet->assessment_windows) + 1, $infantAssessments, $birthday, $enrolledOn);
        $entry['notices'] = [...array_column($missed, 'notice'), ...$entry['notices']];

        return $entry;
    }

    // Keeps a missed prior window visible and computes the current window's last eligible date.
    private function recordOne(EccdInstrument $booklet, EccdWindow $window, Collection $assessments, CarbonImmutable $born, CarbonImmutable $enrolled): array
    {
        $missed = $this->missedWindows($booklet, $window->sequence, $assessments, $born, $enrolled);
        $overdueSince = $missed[0]['ended_on'] ?? null;
        $notices = array_column($missed, 'notice');
        $checked = $assessments->contains('sequence', $window->sequence);
        $status = match (true) {
            $checked => DueStatus::Current,
            $overdueSince !== null => DueStatus::Overdue,
            default => DueStatus::Due,
        };
        $dueBy = $checked ? null : AssessmentAge::reachesMonths($born, $window->maxMonths + 1)->subDay();

        if (! $checked) {
            $notices[] = [$booklet->code, DueStatus::Due, (string) $window->sequence];
        }

        return $this->entry($status, $booklet->code, $dueBy, $overdueSince !== null, $overdueSince, $notices);
    }

    // Identifies missed Record 1 windows that overlapped the enrollment.
    private function missedWindows(EccdInstrument $booklet, int $before, Collection $assessments, CarbonImmutable $born, CarbonImmutable $enrolled): array
    {
        $completed = $assessments->keyBy('sequence');
        $missed = [];
        foreach (array_slice($booklet->assessment_windows, 0, $before - 1) as $index => [$min, $max]) {
            $ended = AssessmentAge::reachesMonths($born, $max + 1);
            if (! $completed->has($index + 1) && $enrolled->lt($ended)) {
                $missed[] = ['ended_on' => $ended->subDay(), 'notice' => [$booklet->code, DueStatus::Overdue, (string) ($index + 1)]];
            }
        }

        return $missed;
    }

    // Schedules the first Record 2 assessment and renews it at the guide's routine interval.
    private function recordTwo(EccdInstrument $booklet, Collection $assessments, CarbonImmutable $born, CarbonImmutable $enrolled, CarbonImmutable $today): array
    {
        if ($assessments->count() >= $booklet->max_evaluations) {
            return $this->entry(DueStatus::Complete, $booklet->code);
        }

        $latest = $assessments->first();
        $eligible = AssessmentAge::reachesMonths($born, $booklet->age_min_months);
        $first = $enrolled->max($eligible)->addMonthsNoOverflow(config('kidlink.eccd.first_enrollment_months'));
        $dueBy = $latest === null ? $first : $latest->tested_on->addMonthsNoOverflow($this->routineInterval($booklet));
        $status = match (true) {
            $today->gt($dueBy) => DueStatus::Overdue,
            $latest === null || $today->equalTo($dueBy) => DueStatus::Due,
            default => DueStatus::Current,
        };

        $notices = in_array($status, [DueStatus::Due, DueStatus::Overdue], true)
            ? [[$booklet->code, $status, (string) (($latest?->sequence ?? 0) + 1)]]
            : [];

        return $this->entry($status, $booklet->code, $dueBy, notices: $notices);
    }

    // Reads the annual interval for Record 2 from the administration guide.
    private function routineInterval(EccdInstrument $booklet): int
    {
        foreach ($this->reference->metadata('interpretation')['routine_monitoring_schedule']['age_bands'] as $band) {
            if ($band['min_months'] === $booklet->age_min_months) {
                return $band['interval_months'];
            }
        }

        throw new \LogicException('The ECCD instrument has no routine monitoring interval.');
    }

    // Supplies consistent due information to the roster.
    private function entry(DueStatus $status, ?Instrument $instrument = null, ?CarbonImmutable $dueBy = null, bool $missedWindow = false, ?CarbonImmutable $overdueSince = null, array $notices = []): array
    {
        return compact('status', 'instrument', 'dueBy', 'missedWindow', 'overdueSince', 'notices');
    }
}
