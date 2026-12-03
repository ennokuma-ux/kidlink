<?php

namespace App\Modules\Eccd\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\ItemSection;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Enums\StartPoint;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdAssessmentPlan;
use App\Modules\Eccd\Services\EccdSchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaveEccdDetails
{
    // Receives the assessment planning and draft services.
    public function __construct(
        private EccdAssessmentPlan $plans,
        private EccdSchoolYear $years,
        private ChangeEccdDraft $drafts,
    ) {}

    // Creates one draft in the selected term with the official age-based booklet slot.
    public function start(User $actor, Student $student, array $details): EccdEvaluation
    {
        return DB::transaction(
            // Serializes assessment creation for this child and preserves legacy storage sequences.
            function () use ($actor, $student, $details): EccdEvaluation {
            $year = $this->years->lock();
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            Gate::forUser($actor)->authorize('start', [EccdEvaluation::class, $child]);
            $date = CarbonImmutable::parse($details['tested_on']);
            $plan = $this->plans->forDate($child, $date, $year, isset($details['term_id']) ? (int) $details['term_id'] : null);
            $age = $plan['age'];
            $window = $plan['window'];
            $instrument = $plan['booklet']->code;
            $start = $this->startPoint($instrument, $age->totalMonths(), $details['start_point'] ?? null);
            $enrollment = $plan['enrollment'];
            $draft = EccdEvaluation::create($this->details($details) + [
                'student_id' => $child->id,
                'school_year_id' => $year->id,
                'enrollment_id' => $enrollment?->id,
                'section_id' => $enrollment?->section_id,
                'instrument' => $instrument,
                'sequence' => $this->storageSequence($child, $instrument, $plan['sequence']),
                'booklet_sequence' => $plan['sequence'],
                'assessment_term_id' => $plan['term']->id,
                'is_term_recheck' => $plan['recheck'],
                'window_min_months' => $window?->minMonths,
                'window_max_months' => $window?->maxMonths,
                'tested_on' => $date,
                'age_years' => $age->years,
                'age_months' => $age->months,
                'age_days' => $age->days,
                'age_total_months' => $age->totalMonths(),
                'examiner_id' => $actor->id,
                'examiner_name' => $actor->full_name,
                'start_point' => $start,
                'status' => EvaluationStatus::Draft,
            ]);

            if ($start === StartPoint::OptionalStart) {
                $this->creditInfantItems($draft);
            }

            return $draft;
            }, config('kidlink.eccd.transaction_attempts'));
    }

    // Keeps the original unique sequence constraint while allowing a booklet slot to recur in later terms.
    private function storageSequence(Student $child, Instrument $instrument, int $slot): int
    {
        $evaluations = EccdEvaluation::query()->where('student_id', $child->id)->where('instrument', $instrument);

        return (clone $evaluations)->where('sequence', $slot)->exists() ? (int) $evaluations->max('sequence') + 1 : $slot;
    }

    // Updates the snapshot and notes and permits a start-point change before any manual mark.
    public function update(User $actor, EccdEvaluation $evaluation, array $details): void
    {
        // Saves details and any derived infant marks as one revision.
        $this->drafts->execute($actor, $evaluation, (int) $details['revision'], function (EccdEvaluation $draft) use ($details): void {
            if (isset($details['start_point'])) {
                $this->applyStartPoint($draft, $details['start_point']);
            }

            $draft->update($this->details($details));
        });
    }

    // Applies the CDW's start-point choice from the checklist before manual marking.
    public function updateStart(User $actor, EccdEvaluation $evaluation, string $start, int $revision): void
    {
        // Keeps the prefill and start-point choice in the same transaction.
        $this->drafts->execute($actor, $evaluation, $revision, function (EccdEvaluation $draft) use ($start): void {
            $this->applyStartPoint($draft, $start);
        });
    }

    // Changes infant credits in sync with the saved administration choice.
    private function applyStartPoint(EccdEvaluation $draft, string $requested): void
    {
        $start = $this->startPoint($draft->instrument, $draft->age_total_months, $requested);

        if ($start === $draft->start_point) {
            return;
        }

        if ($draft->marks()->whereIn('mark', [Mark::Present->value, Mark::Absent->value])->exists()) {
            throw ValidationException::withMessages(['start_point' => __('eccd_checklist.errors.start_marked')]);
        }

        $draft->marks()->where('mark', Mark::CreditedSkip->value)->delete();
        if ($start === StartPoint::OptionalStart) {
            $this->creditInfantItems($draft);
        }

        $draft->update(['start_point' => $start]);
    }

    // Validates that the selected start point is available for this booklet and age.
    private function startPoint(Instrument $instrument, int $months, ?string $requested): ?StartPoint
    {
        $start = $requested === null ? StartPoint::ItemOne : StartPoint::from($requested);

        if ($start === StartPoint::OptionalStart && ($instrument !== Instrument::RecordOne
            || $months < config('kidlink.eccd.optional_start_min_months'))) {
            throw ValidationException::withMessages(['start_point' => __('eccd_checklist.errors.optional_start', [
                'months' => config('kidlink.eccd.optional_start_min_months'),
            ])]);
        }

        return $instrument === Instrument::RecordOne ? $start : null;
    }

    // Keeps the assessment snapshot and workbook notes independent of later profile edits.
    private function details(array $details): array
    {
        return Arr::only($details, ['place', 'siblings_count', 'birth_order']) + [
            'presently_studying' => (bool) $details['presently_studying'],
            'school_name' => $details['presently_studying'] ? $details['school_name'] : null,
            'examiner_notes' => $details['examiner_notes'] ?? [],
        ];
    }

    // Inserts the official infant credits in one statement when the optional start is saved.
    private function creditInfantItems(EccdEvaluation $evaluation): void
    {
        $items = DB::table('eccd_items')->where('instrument', $evaluation->instrument->value)
            ->where('section', ItemSection::Infant->value)
            ->selectRaw('CAST(? AS BIGINT) as evaluation_id, id, ? as mark', [$evaluation->id, Mark::CreditedSkip->value]);

        DB::table('eccd_evaluation_items')->insertUsing(['evaluation_id', 'item_id', 'mark'], $items);
    }
}
