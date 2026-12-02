<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdInterpretationBand;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EccdScoring
{
    // Uses the exact printed age and raw-score interval for a domain.
    public function scaled(Instrument $instrument, int $months, int $domainId, int $raw): ?int
    {
        $score = $this->ageBand($instrument, $months)->where('domain_id', $domainId)
            ->where('raw_min', '<=', $raw)->where('raw_max', '>=', $raw)->value('scaled');

        return $score === null ? null : (int) $score;
    }

    // Returns a printed standard-score value or null for a sum absent from the table.
    public function standard(Instrument $instrument, int $sum): ?int
    {
        $score = DB::table('eccd_standard_scores')->where('instrument', $instrument->value)
            ->where('sum_min', '<=', $sum)->where('sum_max', '>=', $sum)->value('standard_score');

        return $score === null ? null : (int) $score;
    }

    // Resolves the applicable published interpretation, including its open-ended ranges.
    public function interpretation(ScoreType $type, ?int $score, ?Collection $bands = null): ?EccdInterpretationBand
    {
        if ($score === null) {
            return null;
        }

        $bands ??= $this->bands($type);

        // Checks the inclusive printed limits when they exist.
        return $bands->first(function (EccdInterpretationBand $band) use ($score): bool {
            return ($band->min_score === null || $band->min_score <= $score)
                && ($band->max_score === null || $band->max_score >= $score);
        });
    }

    // Loads the official bands for a score type once per assessment or display.
    public function bands(ScoreType $type): Collection
    {
        return EccdInterpretationBand::query()->where('type', $type->value)->get();
    }

    // Flags scores in the supervisor reporting ranges from the official monitoring bands.
    public function needsReferral(iterable $scaled, ?int $standard, ?Collection $bands = null): bool
    {
        $bands ??= EccdInterpretationBand::all();
        $monitoring = $bands->whereNotNull('monitor_after_months');
        $standardMax = $monitoring->where('type', ScoreType::Standard)->max('max_score');
        $scaledMax = $monitoring->where('type', ScoreType::Scaled)->max('max_score');

        if ($standard !== null && $standardMax !== null && $standard <= $standardMax) {
            return true;
        }

        foreach ($scaled as $score) {
            if ($score !== null && $scaledMax !== null && $score <= $scaledMax) {
                return true;
            }
        }

        return false;
    }

    // Tallies raw scores and joins their age-specific scaled ranges in a single query.
    public function domainScores(EccdEvaluation $evaluation): Collection
    {
        $raw = DB::table('eccd_domains as domains')
            ->join('eccd_items as items', 'items.domain_id', '=', 'domains.id')
            // Counts only checked marks for this assessment, keeping zero-raw-score domains.
            ->leftJoin('eccd_evaluation_items as marks', function (\Illuminate\Database\Query\JoinClause $join) use ($evaluation): void {
                $join->on('marks.item_id', '=', 'items.id')->where('marks.evaluation_id', $evaluation->id)
                    ->whereIn('marks.mark', [Mark::Present->value, Mark::CreditedSkip->value]);
            })
            ->where('domains.instrument', $evaluation->instrument->value)
            ->selectRaw('domains.id as domain_id, COUNT(marks.id) as raw')
            ->groupBy('domains.id');

        return DB::query()->fromSub($raw, 'raw_scores')
            // Joins only the scaled intervals printed for this child's age.
            ->leftJoinSub($this->ageBand($evaluation->instrument, $evaluation->age_total_months), 'ranges', function (\Illuminate\Database\Query\JoinClause $join): void {
                $join->on('ranges.domain_id', '=', 'raw_scores.domain_id')
                    ->on('ranges.raw_min', '<=', 'raw_scores.raw')->on('ranges.raw_max', '>=', 'raw_scores.raw');
            })
            ->get(['raw_scores.domain_id', 'raw_scores.raw', 'ranges.scaled']);
    }

    // Selects the score table for the booklet and completed age in months.
    private function ageBand(Instrument $instrument, int $months): Builder
    {
        return DB::table('eccd_scaled_scores')->where('instrument', $instrument->value)
            ->where('age_min_months', '<=', $months)->where('age_max_months', '>=', $months);
    }
}
