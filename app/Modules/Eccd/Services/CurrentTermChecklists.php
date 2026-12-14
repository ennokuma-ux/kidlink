<?php

namespace App\Modules\Eccd\Services;

use App\Models\Student;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Models\EccdDomain;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdItem;
use App\Modules\SchoolYear\Models\AssessmentTerm;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class CurrentTermChecklists
{
    // Shares the booklet's scaled-score plotting logic with the CDW roster.
    public function __construct(private EccdCharts $charts) {}

    // Finds the official term covering the selected day, including its first and last days.
    public function term(?SchoolYear $year, string $date): ?AssessmentTerm
    {
        return $year?->assessmentTerms()->where('starts_on', '<=', $date)->where('ends_on', '>=', $date)
            ->orderBy('number')->first();
    }

    // Counts children with a published checklist on or before the date in the current term.
    public function finalizedCount(AssessmentTerm $term, Builder $roster, string $date): int
    {
        return EccdEvaluation::query()->finalized()
            ->where('assessment_term_id', $term->id)->whereDate('tested_on', '<=', $date)
            ->whereIn('student_id', (clone $roster)->select('students.id'))->distinct()->count('student_id');
    }

    // Loads current-term checklist status, its official band, and saved progress for one page.
    public function forPage(?AssessmentTerm $term, Collection $children, string $date): Collection
    {
        if ($term === null || $children->isEmpty()) {
            return collect();
        }

        return EccdEvaluation::query()->where('assessment_term_id', $term->id)->whereDate('tested_on', '<=', $date)
            ->whereIn('student_id', $children->pluck('id'))
            ->with('interpretation')->withCount('marks')
            ->addSelect(['items_total' => EccdItem::query()->selectRaw('COUNT(*)')
                ->whereColumn('eccd_items.instrument', 'eccd_evaluations.instrument')])
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [EvaluationStatus::Draft->value])
            ->orderBy('tested_on')->orderBy('id')->get()->keyBy('student_id');
    }

    // Reads the domains common to the official booklet reference data in booklet order.
    public function domains(): Collection
    {
        return EccdDomain::query()->selectRaw('key, MIN(position) AS booklet_position')->groupBy('key')
            ->orderBy('booklet_position')->orderBy('key')->pluck('key');
    }

    // Plots only the selected child's published, saved domain scores from this term.
    public function scoreProfile(?AssessmentTerm $term, ?Student $child, string $date): ?array
    {
        if ($term === null || $child === null) {
            return null;
        }

        $evaluation = EccdEvaluation::query()->finalized()->where('assessment_term_id', $term->id)
            ->where('student_id', $child->id)->whereDate('tested_on', '<=', $date)
            ->with('scores')->latest('tested_on')->orderByDesc('id')->first();
        if ($evaluation === null || $evaluation->scores->whereNotNull('scaled')->isEmpty()) {
            return null;
        }

        $domains = EccdDomain::query()->where('instrument', $evaluation->instrument)->orderBy('position')->get();

        return [
            'evaluation' => $evaluation,
            'plot' => $this->charts->profiles(collect([$evaluation]), $domains)[$evaluation->id],
        ];
    }
}
