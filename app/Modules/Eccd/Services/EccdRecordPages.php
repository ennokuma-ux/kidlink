<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Profiling\Enums\GuardianRelationship;
use App\Modules\Profiling\Enums\StudentSex;

class EccdRecordPages
{
    // Receives the source pages and the server-rendered chart data builder.
    public function __construct(private EccdReference $reference, private EccdCharts $charts) {}

    // Loads finalized results for the selected booklet and prepares its two charts.
    public function results(EccdEvaluation $evaluation, bool $print = false): array
    {
        $booklet = $this->reference->booklet($evaluation->instrument);
        $domainsQuery = $booklet->domains();
        if ($print) {
            $domainsQuery->with('items');
        }
        $domains = $domainsQuery->get();

        $query = EccdEvaluation::query()->finalized()->where('student_id', $evaluation->student_id)
            ->where('instrument', $evaluation->instrument->value)->with(['scores', 'interpretation'])->orderBy('sequence');
        if ($print) {
            $query->with('marks');
        }
        $assessments = $query->get()->keyBy('id');

        return [
            'evaluation' => $assessments->get($evaluation->id) ?? abort(404),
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

        return $record + ['profile' => $this->profile($evaluation), 'notes' => $this->reference->metadata('examiner-notes'), 'marks' => $marks];
    }
}
