<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdInterpretationBand;
use App\Modules\SchoolYear\ActiveSchoolYear;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class EccdAnalytics
{
    // Uses the same active school year as the official ECCD workflow.
    public function __construct(private ActiveSchoolYear $years) {}

    // Selects each child's latest finalized result for the active year.
    public function latest(?array $studentIds = null): Builder
    {
        $ranked = $this->finalized($studentIds)->where('school_year_id', $this->years->get()?->id)
            ->selectRaw('evaluations.*, ROW_NUMBER() OVER (PARTITION BY student_id ORDER BY tested_on DESC, id DESC) AS position');

        return DB::query()->fromSub($ranked, 'evaluations')->where('evaluations.position', 1);
    }

    // Joins published domain scores to the latest evaluation per child.
    public function scores(?array $studentIds = null): Builder
    {
        return $this->latest($studentIds)
            ->join('eccd_domain_scores as scores', 'scores.evaluation_id', '=', 'evaluations.id')
            ->join('eccd_domains as domains', 'domains.id', '=', 'scores.domain_id');
    }

    // Counts children in each official scaled band by domain and in each standard band overall.
    public function distributions(?array $studentIds = null): array
    {
        $bands = EccdInterpretationBand::query()->orderBy('id')->get()->groupBy('type.value');
        $scaled = $this->joinBands($this->scores($studentIds), ScoreType::Scaled, 'scores.scaled')
            ->selectRaw('domains.name AS domain, bands.id AS band_id, COUNT(*) AS children')
            ->groupBy('domains.name', 'bands.id')->orderBy('domains.name')->orderBy('bands.id')->get()->groupBy('domain');
        $standard = $this->joinBands($this->latest($studentIds), ScoreType::Standard, 'evaluations.standard_score')
            ->selectRaw('bands.id AS band_id, COUNT(*) AS children')->groupBy('bands.id')->pluck('children', 'band_id');
        $domains = DB::table('eccd_domains')->select('name')->selectRaw('MIN(position) AS domain_order')
            ->groupBy('name')->orderBy('domain_order')->orderBy('name')->pluck('name');
        $scaledSeries = [];
        foreach ($bands->get(ScoreType::Scaled->value, collect()) as $band) {
            $data = [];
            foreach ($domains as $domain) {
                $data[] = (int) ($scaled->get($domain)?->firstWhere('band_id', $band->id)?->children ?? 0);
            }
            $scaledSeries[] = ['label' => $band->range_label, 'data' => $data, 'color' => \App\Support\RecordColors::color('band', $band->range_label)];
        }

        $standardSeries = [];
        $standardColors = [];
        foreach ($bands->get(ScoreType::Standard->value, collect()) as $band) {
            $standardSeries[$band->range_label] = (int) ($standard[$band->id] ?? 0);
            $standardColors[$band->range_label] = \App\Support\RecordColors::color('band', $band->range_label);
        }

        return ['domains' => $domains->all(), 'scaled' => $scaledSeries, 'standard' => $standardSeries, 'standardColors' => $standardColors];
    }

    // Matches non-null scores to the official inclusive band limits.
    private function joinBands(Builder $query, ScoreType $type, string $score): Builder
    {
        return $query->join('eccd_interpretation_bands as bands',
            // Handles the lowest and highest bands with an open endpoint.
            function (JoinClause $join) use ($type, $score): void {
                $join->where('bands.type', $type->value)
                    ->whereRaw("$score >= COALESCE(bands.min_score, $score)")
                    ->whereRaw("$score <= COALESCE(bands.max_score, $score)");
            });
    }

    // Counts finalized evaluations without counting legacy observations.
    public function count(?array $studentIds = null): int
    {
        return $this->finalized($studentIds)->count();
    }

    // Restricts the finalized history query to a supplied cohort.
    private function finalized(?array $studentIds): Builder
    {
        $query = DB::table('eccd_evaluations as evaluations')->where('evaluations.status', EvaluationStatus::Finalized->value);

        return $studentIds === null ? $query : $query->whereIntegerInRaw('evaluations.student_id', $studentIds);
    }
}
