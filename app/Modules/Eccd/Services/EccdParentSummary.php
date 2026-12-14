<?php

namespace App\Modules\Eccd\Services;

use App\Models\Student;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdDomain;
use App\Modules\Eccd\Models\EccdEvaluation;

class EccdParentSummary
{
    // Uses the official interpretation bands and existing chart renderer for parent summaries.
    public function __construct(private EccdScoring $scoring, private EccdCharts $charts) {}

    // Reads the child's latest published evaluation and the domains in its instrument.
    public function latest(Student $child, bool $checklist = false, bool $charts = false): ?array
    {
        $evaluation = $child->latestFinalizedEvaluation()->with(['interpretation', 'scores', 'term'])->first();
        if ($evaluation === null) {
            return null;
        }

        $instrument = EccdDomain::where('instrument', $evaluation->instrument)->orderBy('position')
            ->with($checklist ? ['items'] : [])->get();
        $scores = $evaluation->scores->keyBy('domain_id');
        $bands = $this->scoring->bands(ScoreType::Scaled);
        $marks = $checklist ? $evaluation->marks()->get()->keyBy('item_id') : collect();
        $domains = [];
        foreach ($instrument as $domain) {
            $value = $scores->get($domain->id)?->scaled;
            $band = $this->scoring->interpretation(ScoreType::Scaled, $value, $bands);
            $items = [];
            if ($checklist) {
                foreach ($domain->items as $item) {
                    $mark = $marks->get($item->id)?->mark;
                    $items[] = [
                        'text' => $item->text,
                        'mark' => $mark,
                        'achieved' => in_array($mark, [Mark::Present, Mark::CreditedSkip], true),
                    ];
                }
            }

            $domains[] = [
                'name' => __('eccd.domain_'.config('kidlink.eccd.score_domain_aliases.'.$domain->key, $domain->key)),
                'score' => $value, 'band' => $band?->label, 'range' => $band?->range_label,
                'tint' => config('kidlink.eccd.domain_tints.'.$domain->key, 'neutral'),
                'color' => config('kidlink.eccd.domain_bar_colors.'.$domain->key, 'blue'),
                'items' => $items,
            ];
        }

        return [
            'evaluation' => $evaluation,
            'band' => $evaluation->interpretation,
            'domains' => collect($domains),
            'maximum' => $bands->max('max_score'),
            'chart' => $charts ? $this->charts->profiles(collect([$evaluation]), $instrument)[$evaluation->id] : null,
            'terms' => $charts ? $this->termScores($child, $evaluation, $instrument->modelKeys()) : collect(),
        ];
    }

    // Keeps term comparisons in the same school year and instrument as the latest result.
    private function termScores(Student $child, EccdEvaluation $latest, array $domainIds): \Illuminate\Support\Collection
    {
        $evaluations = EccdEvaluation::query()->finalized()->where('student_id', $child->id)
            ->where('school_year_id', $latest->school_year_id)->where('instrument', $latest->instrument)
            ->whereNotNull('assessment_term_id')->with(['term', 'scores'])->orderByDesc('tested_on')->orderByDesc('id')
            ->get()->unique('assessment_term_id')->sortBy('term.number');

        return $evaluations->map(
            // Aligns scores across terms by official domain order.
            function (EccdEvaluation $evaluation) use ($domainIds): array {
                $scores = $evaluation->scores->pluck('scaled', 'domain_id');

                return [
                    'label' => $evaluation->term->label(),
                    'values' => array_map(
                        // Leaves scores that were not calculated blank in the comparison.
                        fn (int $id) => $scores->get($id),
                        $domainIds,
                    ),
                ];
            }
        )->values();
    }
}
