<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Profiling\Enums\GuardianRelationship;
use App\Modules\Profiling\Enums\StudentSex;
use Illuminate\Support\Facades\DB;

class EccdRecordPages
{
    // Receives the source pages and the server-rendered chart data builder.
    public function __construct(private EccdReference $reference, private EccdCharts $charts) {}

    // Loads the latest finalized result for each printed slot and charts the booklet.
    public function results(EccdEvaluation $evaluation, bool $print = false): array
    {
        $booklet = $this->reference->booklet($evaluation->instrument);
        $domainsQuery = $booklet->domains();
        if ($print) {
            $domainsQuery->with('items');
        }
        $domains = $domainsQuery->get();

        $ranked = EccdEvaluation::query()->finalized()->where('student_id', $evaluation->student_id)
            ->where('instrument', $evaluation->instrument->value)
            ->selectRaw('id, ROW_NUMBER() OVER (PARTITION BY COALESCE(booklet_sequence, sequence) ORDER BY tested_on DESC, id DESC) AS position');
        if ($evaluation->instrument === Instrument::RecordTwo) {
            $ranked->where('school_year_id', $evaluation->school_year_id);
        }
        $latest = DB::query()->fromSub($ranked->toBase(), 'booklet_slots')->where('position', 1)->select('id');
        $query = EccdEvaluation::query()->whereIn('id', $latest)->with(['scores', 'interpretation'])
            ->orderByRaw('COALESCE(booklet_sequence, sequence)');
        if ($print) {
            $query->with('marks');
        }
        $assessments = $query->get()->keyBy('id');

        return [
            'evaluation' => $evaluation->loadMissing(['scores', 'interpretation', 'term']),
            'student' => $evaluation->student,
            'booklet' => $booklet,
            'domains' => $domains,
            'assessments' => $assessments,
            'profiles' => $this->charts->profiles($assessments, $domains),
            'standardChart' => $this->charts->standard($booklet, $assessments),
            'followUp' => $this->reference->metadata('interpretation')['follow_up'],
        ];
    }

    // Assembles the booklet's profile fields from the child, parents, and assessment snapshot.
    public function profile(EccdEvaluation $evaluation): array
    {
        $child = $evaluation->student;
        $values = [
            'child_name' => $child->name,
            'sex' => StudentSex::tryFrom($child->sex ?? '')?->label() ?? $child->sex,
            'date_of_birth' => $child->date_of_birth?->toDateString(),
            'barangay' => $child->address_barangay,
            'municipality_or_city' => $child->address_city,
            'province' => $child->address_province,
            'region' => $child->address_region,
            'handedness' => $child->handLabel(),
            'presently_studying' => __('eccd_checklist.'.($evaluation->presently_studying ? 'yes' : 'no')),
            'school_name' => $evaluation->school_name,
            'number_of_siblings' => $evaluation->siblings_count,
            'birth_order' => $evaluation->birth_order,
        ];

        $parents = $child->guardians()->wherePivotIn('relationship', [GuardianRelationship::Father->value, GuardianRelationship::Mother->value])
            ->orderByPivot('is_primary', 'desc')->orderBy('guardians.id')->get()->groupBy('pivot.relationship');

        foreach ($parents as $relationship => $guardians) {
            $guardian = $guardians->first();
            $values[$relationship.'_name'] = $guardian->name;
            $values[$relationship.'_occupation'] = $guardian->occupation;
            $values[$relationship.'_educational_attainment'] = $guardian->educational_attainment?->label();
            $values[$relationship.'_age'] = $guardian->date_of_birth?->lte($evaluation->tested_on)
                ? (int) $guardian->date_of_birth->diffInYears($evaluation->tested_on)
                : null;
        }

        return $this->reference->metadata('sociodemographic-profile') + ['values' => $values];
    }

    // Builds the printed record from one booklet and indexes its responses by assessment and item.
    public function printable(EccdEvaluation $evaluation): array
    {
        $record = $this->results($evaluation, print: true);
        $marks = [];
        foreach ($record['assessments'] as $assessment) {
            $marks[$assessment->id] = $assessment->marks->keyBy('item_id');
        }

        $ranked = $record['assessments']->firstWhere('booklet_sequence', $evaluation->bookletSequence());

        return $record + ['profile' => $this->profile($ranked ?? $evaluation), 'notes' => $this->reference->metadata('examiner-notes'), 'marks' => $marks];
    }
}
