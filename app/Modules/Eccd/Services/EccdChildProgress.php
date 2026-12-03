<?php

namespace App\Modules\Eccd\Services;

use App\Games\GameProgress;
use App\Models\Student;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Support\Collection;

class EccdChildProgress
{
    // Shares the score, chart, and game logic across parent and CDW child pages.
    public function __construct(
        private EccdHistory $history,
        private EccdScoring $scoring,
        private EccdCharts $charts,
        private EccdInterpretationTexts $texts,
        private GameProgress $games,
    ) {}

    // Builds a paginated published assessment summary and the child's topic progress.
    public function forChild(Student $child): array
    {
        $evaluations = $this->history->evaluations($child, forParent: true);
        $details = [];
        if ($evaluations->isNotEmpty()) {
            $bands = $this->scoring->bands(ScoreType::Scaled);
            $texts = $this->texts->localized();
            foreach ($evaluations as $evaluation) {
                $evaluation->setRelation('student', $child);
                $details[$evaluation->id] = $this->evaluation($evaluation, $bands, $texts);
            }
        }

        return [
            'evaluations' => $evaluations,
            'details' => $details,
            'charts' => $this->termCharts($child, $evaluations->getCollection()),
            'games' => $this->games->byTopic($child),
        ];
    }

    // Resolves every saved domain result against the official bands and the localized wording.
    private function evaluation(EccdEvaluation $evaluation, Collection $bands, array $texts): array
    {
        $domains = [];
        foreach ($evaluation->scores->sortBy('domain.position') as $score) {
            $band = $this->scoring->interpretation(ScoreType::Scaled, $score->scaled, $bands);
            $domains[] = [
                'name' => __('eccd.domain_'.$score->domain->key),
                'score' => $score->scaled,
                'band' => $band?->label,
                'text' => $texts[$band?->id][$score->domain->key] ?? null,
            ];
        }

        return [
            'domains' => $domains,
            'summary' => $this->texts->summary($evaluation, $domains, $texts),
            'overall' => $texts[$evaluation->interpretation_band][''] ?? null,
        ];
    }

    // Shows all three terms for each school year represented on the current history page.
    private function termCharts(Student $child, Collection $evaluations): array
    {
        $yearIds = $evaluations->whereNotNull('assessment_term_id')->pluck('school_year_id')->unique();
        if ($yearIds->isEmpty()) {
            return [];
        }

        $published = EccdEvaluation::query()->finalized()->where('student_id', $child->id)
            ->whereIn('school_year_id', $yearIds)->whereNotNull('assessment_term_id')
            ->get(['school_year_id', 'assessment_term_id', 'standard_score', 'tested_on'])->groupBy('school_year_id');
        $years = SchoolYear::query()->whereKey($yearIds)->with('assessmentTerms')->orderByDesc('starts_on')->get();
        $charts = [];
        foreach ($years as $year) {
            $charts[$year->label] = $this->charts->terms($year->assessmentTerms, $published->get($year->id));
        }

        return $charts;
    }
}
