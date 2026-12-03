<?php

namespace App\Modules\Eccd\Services;

use App\Models\Student;
use App\Modules\Eccd\Models\EccdEvaluation;
use Illuminate\Pagination\LengthAwarePaginator;

class EccdHistory
{
    // Pages official assessments, loading domain scores only for the published summary.
    public function evaluations(Student $child, bool $forParent = false): LengthAwarePaginator
    {
        $query = EccdEvaluation::query()->where('student_id', $child->id)->with(['interpretation', 'term'])
            ->orderByDesc('tested_on')->orderByDesc('id');

        if ($forParent) {
            $query->finalized()->with(['scores.domain', 'term.schoolYear']);
        }

        return $query->paginate(config('kidlink.eccd.page_size'), pageName: $forParent ? 'scores_page' : 'evaluations_page')->withQueryString();
    }

    // Preserves the old observations as a paginated, read-only history.
    public function legacy(Student $child): LengthAwarePaginator
    {
        return $child->eccdRecords()->orderByDesc('assessed_at')->orderByDesc('id')
            ->paginate(config('kidlink.eccd.page_size'), pageName: 'legacy_page')->withQueryString();
    }

}
