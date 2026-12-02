<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\Mark;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class EccdAnalytics
{
    public const PERCENTAGE_SQL = 'SUM(scores.raw) * 100.0 / NULLIF(SUM(domains.item_count), 0)';

    // Supplies normalized domain scores from published ECCD assessments.
    public function scores(?array $studentIds = null): Builder
    {
        return $this->finalized($studentIds)
            ->join('eccd_domain_scores as scores', 'scores.evaluation_id', '=', 'evaluations.id')
            ->join('eccd_domains as domains', 'domains.id', '=', 'scores.domain_id');
    }

    // Aggregates checked items and the official item counts for each domain.
    public function totals(?array $studentIds, bool $perStudent = false): Builder
    {
        $query = $this->scores($studentIds)->groupBy('domains.name')
            ->selectRaw('domains.name as domain, SUM(domains.item_count) as total, SUM(scores.raw) as achieved');

        if ($perStudent) {
            $query->addSelect('evaluations.student_id')->groupBy('evaluations.student_id');
        }

        return $query;
    }

    // Counts published assessments or limits the count to an analytics cohort.
    public function count(?array $studentIds = null): int
    {
        return $this->finalized($studentIds)->count();
    }

    // Supplies the existing analytics chart keys from official checks and hyphens.
    public function statuses(?array $studentIds): array
    {
        $marks = $this->finalized($studentIds)
            ->join('eccd_evaluation_items as marks', 'marks.evaluation_id', '=', 'evaluations.id')
            ->selectRaw('marks.mark, COUNT(*) as total')->groupBy('marks.mark')->pluck('total', 'mark');

        return [
            'Achieved' => (int) ($marks[Mark::Present->value] ?? 0) + (int) ($marks[Mark::CreditedSkip->value] ?? 0),
            'In Progress' => 0,
            'Not Yet' => (int) ($marks[Mark::Absent->value] ?? 0),
        ];
    }

    // Selects only finalized assessments and restricts the query to a supplied cohort.
    private function finalized(?array $studentIds): Builder
    {
        $query = DB::table('eccd_evaluations as evaluations')->where('evaluations.status', EvaluationStatus::Finalized->value);

        return $studentIds === null ? $query : $query->whereIn('evaluations.student_id', $studentIds);
    }
}
