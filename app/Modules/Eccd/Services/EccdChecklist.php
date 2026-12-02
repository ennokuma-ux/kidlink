<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Models\EccdDomain;
use App\Modules\Eccd\Models\EccdEvaluation;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;

class EccdChecklist
{
    // Allows an eligible Record 1 draft to change its start until manual marking begins.
    public function canChooseStart(EccdEvaluation $evaluation): bool
    {
        return $evaluation->instrument === Instrument::RecordOne
            && $evaluation->age_total_months >= config('kidlink.eccd.optional_start_min_months')
            && $evaluation->marks()->whereIn('mark', [Mark::Present->value, Mark::Absent->value])->doesntExist();
    }

    // Builds each domain's progress from one instrument and the assessment's saved marks.
    public function progress(EccdEvaluation $evaluation): array
    {
        $marks = $evaluation->marks()->get()->keyBy('item_id');
        $domains = EccdDomain::query()->where('instrument', $evaluation->instrument->value)->orderBy('position')->with('items')->get();
        $progress = [];

        foreach ($domains as $domain) {
            $progress[$domain->key] = ['domain' => $domain, ...$this->domain($evaluation, $domain->items, $marks)];
        }

        return $progress;
    }

    // Follows the booklet order to find unmarked items, missing comments, and the current stop state.
    public function domain(EccdEvaluation $evaluation, Collection $items, Collection $marks): array
    {
        $unmarked = [];
        $missingComments = [];
        $last = null;
        $streak = 0;
        $visibleMarks = [];

        foreach ($items as $item) {
            $saved = $marks->get($item->id);
            if ($saved === null) {
                $unmarked[] = $item;
                continue;
            }

            $visibleMarks[$item->id] = $saved;
            if ($saved->mark === Mark::Present || $saved->mark === Mark::Absent) {
                $last = $item;
                $streak = $saved->mark === Mark::Absent ? $streak + 1 : 0;
            }

            if ($saved->mark === Mark::Absent && blank($saved->comment)) {
                $missingComments[] = $item;
            }
        }

        $stopped = $evaluation->instrument === Instrument::RecordOne && $streak >= config('kidlink.eccd.stop_after_absences');

        return [
            'marks' => $visibleMarks,
            'unmarked' => $unmarked,
            'missingComments' => $missingComments,
            'last' => $last,
            'next' => $stopped ? null : ($unmarked[0] ?? null),
            'streak' => $streak,
            'stopped' => $stopped,
            'completed' => count($visibleMarks),
        ];
    }

    // Issues a confirmation token bound to the exact draft revision the CDW reviewed.
    public function token(EccdEvaluation $evaluation): string
    {
        return Crypt::encryptString($this->revisionKey($evaluation));
    }

    // Checks that the reviewed version still matches the locked draft.
    public function matchesReview(EccdEvaluation $evaluation, string $token): bool
    {
        try {
            return hash_equals($this->revisionKey($evaluation), Crypt::decryptString($token));
        } catch (DecryptException) {
            return false;
        }
    }

    // Identifies the assessment and version used in a review token.
    private function revisionKey(EccdEvaluation $evaluation): string
    {
        return $evaluation->id.':'.$evaluation->revision;
    }

    // Reports whether each domain has a full set of valid marks and absent comments.
    public function isComplete(array $progress): bool
    {
        foreach ($progress as $domain) {
            if ($domain['unmarked'] !== [] || $domain['missingComments'] !== []) {
                return false;
            }
        }

        return $progress !== [];
    }
}
