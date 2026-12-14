<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdInstrument;
use Illuminate\Support\Collection;

class EccdCharts
{
    // Receives the interpretation ranges used to define the scaled-score axis.
    public function __construct(private EccdScoring $scoring) {}

    // Creates an official scaled profile for each assessment in the booklet.
    public function profiles(Collection $assessments, Collection $domains): array
    {
        $bands = $this->scoring->bands(ScoreType::Scaled);
        $ticks = range($bands->min('min_score'), $bands->max('max_score'));
        $profiles = [];

        foreach ($assessments as $assessment) {
            $scores = $assessment->scores->keyBy('domain_id');
            $columns = [];
            foreach ($domains as $domain) {
                $columns[] = [
                    'label' => __('eccd.domain_'.$domain->key),
                    'score' => $scores->get($domain->id)?->scaled,
                    'color' => $this->domainColor($domain->key),
                ];
            }

            $profiles[$assessment->id] = $this->plot($ticks, $columns);
        }

        return $profiles;
    }

    // Resolves the domain's progress-bar token for SVG and canvas plots.
    private function domainColor(string $domain): string
    {
        $token = config('kidlink.eccd.domain_bar_colors.'.$domain, 'blue');

        return config('kidlink.theme.brand.'.$token) ?? config('kidlink.theme.adult.'.$token);
    }

    // Places each standard score in its assessment column and leaves printed gaps empty.
    public function standard(EccdInstrument $booklet, Collection $assessments): array
    {
        $assessments = $assessments->keyBy(
            // Uses the displayed booklet column, including Record 1 term re-checks.
            static fn (EccdEvaluation $evaluation): int => $evaluation->bookletSequence()
        );
        $columns = [];
        for ($sequence = 1; $sequence <= $booklet->max_evaluations; $sequence++) {
            $evaluation = $assessments->get($sequence);
            $window = $booklet->assessment_windows[$sequence - 1] ?? null;
            $columns[] = [
                'label' => $window === null
                    ? __('eccd_checklist.evaluation_number', ['number' => $sequence])
                    : __('eccd_checklist.age_window', ['min' => $window[0], 'max' => $window[1]]),
                'date' => $evaluation?->tested_on->toDateString(),
                'score' => $evaluation?->standard_score,
            ];
        }

        return $this->standardPlot($columns);
    }

    // Charts a school year's published standard scores and leaves missing terms empty.
    public function terms(Collection $terms, Collection $assessments): array
    {
        $columns = [];
        $assessments = $assessments->keyBy('assessment_term_id');
        foreach ($terms as $term) {
            $evaluation = $assessments->get($term->id);
            $columns[] = [
                'label' => __('eccd_terms.term', ['number' => $term->number]),
                'date' => $evaluation?->tested_on->toDateString(),
                'score' => $evaluation?->standard_score,
            ];
        }

        return $this->standardPlot($columns);
    }

    // Applies the existing standard-score axis to the selected columns.
    private function standardPlot(array $columns): array
    {
        $scale = config('kidlink.eccd.chart');

        return $this->plot(range($scale['minimum_standard'], $scale['maximum_standard'], $scale['standard_step']), $columns);
    }

    // Projects score columns onto an SVG grid without drawing through missing values.
    private function plot(array $ticks, array $columns): array
    {
        $left = 42;
        $right = 662;
        $top = 14;
        $bottom = 305;
        $min = $ticks[0];
        $max = $ticks[array_key_last($ticks)];
        $grid = [];
        foreach ($ticks as $score) {
            $grid[$score] = $this->y($score, $min, $max, $top, $bottom);
        }

        $spacing = ($right - $left) / count($columns);
        $points = [];
        $segments = [];
        $previous = null;
        foreach ($columns as $index => &$column) {
            $column['x'] = round($left + ($index + 0.5) * $spacing, 2);
            if ($column['score'] === null) {
                $previous = null;

                continue;
            }

            $point = [$column['x'], $this->y($column['score'], $min, $max, $top, $bottom), $column['score']];
            if ($previous !== null) {
                $segments[] = [$previous, $point];
            }

            $points[] = $point;
            $previous = $point;
        }

        return compact('grid', 'columns', 'points', 'segments', 'left', 'right', 'top', 'bottom');
    }

    // Maps a numeric score to its vertical position on the selected axis.
    private function y(int $score, int $min, int $max, int $top, int $bottom): float
    {
        return round($bottom - ($score - $min) * ($bottom - $top) / ($max - $min), 2);
    }
}
