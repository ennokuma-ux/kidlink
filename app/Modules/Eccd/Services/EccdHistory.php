<?php

namespace App\Modules\Eccd\Services;

use App\Models\Student;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdEvaluation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class EccdHistory
{
    // Receives the official interpretation bands used on Milestones.
    public function __construct(private EccdScoring $scoring) {}

    // Loads the child's bounded set of official evaluations with interpretation and scores.
    public function evaluations(Student $child, bool $forParent = false): Collection
    {
        $query = EccdEvaluation::query()->where('student_id', $child->id)->with('interpretation')
            ->orderByDesc('tested_on')->orderByDesc('id');

        if ($forParent) {
            $query->finalized()->with('scores.domain');
        }

        return $query->get();
    }

    // Preserves the old observations as a paginated, read-only history.
    public function legacy(Student $child): LengthAwarePaginator
    {
        return $child->eccdRecords()->orderByDesc('assessed_at')->orderByDesc('id')
            ->paginate(config('kidlink.eccd.page_size'), pageName: 'legacy_page')->withQueryString();
    }

    // Supplies simple official developmental levels by evaluation and domain.
    public function parentLevels(Collection $evaluations): array
    {
        $bands = $this->scoring->bands(ScoreType::Scaled);
        $levels = [];

        foreach ($evaluations as $evaluation) {
            $scores = $evaluation->scores->sortBy('domain.position');
            foreach ($scores as $score) {
                $levels[$evaluation->id][] = [
                    'domain' => $score->domain,
                    'band' => $this->scoring->interpretation(ScoreType::Scaled, $score->scaled, $bands),
                ];
            }
        }

        return $levels;
    }
}
