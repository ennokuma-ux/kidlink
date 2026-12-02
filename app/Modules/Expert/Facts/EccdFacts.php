<?php

namespace App\Modules\Expert\Facts;

use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdInterpretationBand;
use App\Modules\Eccd\Services\EccdScoring;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EccdFacts implements FactProvider
{
    // Receives the official interpretation service for all score comparisons.
    public function __construct(private EccdScoring $scoring) {}

    // Loads two finalized assessments per child and matches domains by official code.
    public function load(Collection $enrollments, SchoolYear $year, CarbonImmutable $today): array
    {
        $ranked = DB::table('eccd_evaluations')->whereIn('student_id', $enrollments->pluck('student_id'))
            ->where('status', EvaluationStatus::Finalized->value)->where('tested_on', '<', $today->addDay()->toDateString())
            ->selectRaw('id, ROW_NUMBER() OVER (PARTITION BY student_id ORDER BY tested_on DESC, id DESC) AS position');
        $evaluations = EccdEvaluation::query()->whereIn('id', DB::query()->fromSub($ranked, 'ranked')->where('position', '<=', 2)->select('id'))
            ->with('scores.domain')->orderByDesc('tested_on')->orderByDesc('id')->get()->groupBy('student_id');
        $bands = EccdInterpretationBand::all();
        $output = [];
        foreach ($evaluations as $studentId => $history) {
            $set = new FactSet;
            $latest = $history[0];
            $previous = $history[1] ?? null;
            $previousScores = $previous?->scores->keyBy('domain.key');

            $this->score($set, 'eccd.standard', 'score', ScoreType::Standard, $bands, $latest,
                $latest->standard_score, $previous, $previous?->standard_score);
            foreach ($latest->scores as $score) {
                $code = $score->domain->key;
                $this->score($set, 'eccd.domain', 'scaled_score', ScoreType::Scaled, $bands, $latest, $score->scaled,
                    $previous, $previousScores?->get($code)?->scaled, $code, $score->domain->name);
            }
            $output[$studentId] = $set;
        }

        return $output;
    }

    // Records current and prior scores, the published band, and the monitoring boundary.
    private function score(FactSet $set, string $prefix, string $scoreKey, ScoreType $type, Collection $bands,
        EccdEvaluation $latest, ?int $value, ?EccdEvaluation $previous, ?int $prior, ?string $subject = null, ?string $name = null): void
    {
        if ($value === null) {
            return;
        }

        $bands = $bands->where('type', $type);
        $band = $this->scoring->interpretation($type, $value, $bands);
        $months = $band?->monitor_after_months;
        $evidence = $this->evidence($latest, $value, $band);
        $key = [$latest->id, $latest->revision];
        $tokens = ['months' => $months, 'domain' => $name];
        $set->put("$prefix.$scoreKey", new Fact($value, $evidence, $key, $tokens), $subject);
        $set->put("$prefix.band", new Fact($band?->label, $evidence, $key, $tokens), $subject);
        $set->put("$prefix.monitor_months", new Fact($months, $evidence, $key, $tokens), $subject);

        if ($previous === null || $prior === null) {
            return;
        }

        $earlier = $this->scoring->interpretation($type, $prior, $bands);
        $due = $earlier?->monitor_after_months === null ? null : $previous->tested_on->addMonthsNoOverflow($earlier->monitor_after_months);
        $pair = $evidence + ['previous' => $this->evidence($previous, $prior, $earlier), 'monitor_due' => $due?->toDateString()];
        $pairKey = [$key, [$previous->id, $previous->revision]];
        $persisted = $months !== null && $due !== null && $latest->tested_on->gte($due);
        $set->put("$prefix.low_persisted", new Fact($persisted, $pair, $pairKey, $tokens), $subject);

        if ($subject !== null) {
            $set->put("$prefix.drop", new Fact($prior - $value, $pair, $pairKey, $tokens), $subject);
        }
    }

    // Identifies the finalized result and its published interpretation.
    private function evidence(EccdEvaluation $evaluation, int $score, ?EccdInterpretationBand $band): array
    {
        return [
            'source' => 'eccd', 'evaluation_id' => $evaluation->id, 'date' => $evaluation->tested_on->toDateString(),
            'score' => $score, 'band' => $band?->label, 'monitor_months' => $band?->monitor_after_months,
        ];
    }
}
