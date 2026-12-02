<?php

namespace App\Modules\Eccd\Actions;

use App\Models\User;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdItem;
use App\Modules\Eccd\Services\EccdChecklist;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkEccdItem
{
    // Receives the shared draft lock and the booklet progress reader.
    public function __construct(private ChangeEccdDraft $drafts, private EccdChecklist $checklist) {}

    // Saves the response and any automatic stopping marks for that domain.
    public function save(User $actor, EccdEvaluation $evaluation, EccdItem $item, Mark $mark, ?string $comment, int $revision): array
    {
        // Validates the item under the draft lock and saves its effect as one change.
        return $this->drafts->execute($actor, $evaluation, $revision, function (EccdEvaluation $draft) use ($item, $mark, $comment): array {
            $items = $this->items($draft, $item);
            $state = $this->state($draft, $items);
            $this->validateMark($draft, $item, $mark, $comment, $state);

            $draft->marks()->updateOrCreate(['item_id' => $item->id], ['mark' => $mark, 'comment' => $comment]);
            if ($draft->instrument === Instrument::RecordOne
                && ($item->id === $state['next']?->id || $item->id === $state['last']?->id)) {
                $this->updateStop($draft, $item, $items);
            }

            return $this->state($draft, $items);
        });
    }

    // Reverses the last manual Record 1 mark and any stopping marks it generated.
    public function undo(User $actor, EccdEvaluation $evaluation, EccdItem $item, int $revision): void
    {
        // Validates that this is the last recorded response before clearing it.
        $this->drafts->execute($actor, $evaluation, $revision, function (EccdEvaluation $draft) use ($item): void {
            $items = $this->items($draft, $item);
            $state = $this->state($draft, $items);
            if ($draft->instrument !== Instrument::RecordOne || $state['last']?->id !== $item->id) {
                throw ValidationException::withMessages(['mark' => __('eccd_checklist.errors.undo_last')]);
            }

            $draft->marks()->where('item_id', $item->id)->delete();
            $this->removeStops($draft, $this->remainingIds($items, $item));
        });
    }

    // Restricts marking to items from the evaluated booklet and loads the ordered domain.
    private function items(EccdEvaluation $evaluation, EccdItem $item): Collection
    {
        abort_unless($item->instrument === $evaluation->instrument, 404);

        return EccdItem::query()->where('domain_id', $item->domain_id)->orderBy('number')->get();
    }

    // Reads the current saved state for just the edited domain.
    private function state(EccdEvaluation $draft, Collection $items): array
    {
        $marks = $draft->marks()->whereIn('item_id', $items->modelKeys())->get()->keyBy('item_id');

        return $this->checklist->domain($draft, $items, $marks);
    }

    // Accepts manual checks and hyphens and preserves Record 1's item order.
    private function validateMark(EccdEvaluation $draft, EccdItem $item, Mark $mark, ?string $comment, array $state): void
    {
        if (! in_array($mark, [Mark::Present, Mark::Absent], true)) {
            throw ValidationException::withMessages(['mark' => __('eccd_checklist.errors.manual_mark')]);
        }

        if ($mark === Mark::Absent && blank($comment)) {
            throw ValidationException::withMessages(['comment' => __('eccd_checklist.errors.absent_comment')]);
        }

        $changesOnlyComment = $mark === Mark::Absent && ($state['marks'][$item->id]->mark ?? null) === Mark::Absent;
        if ($draft->instrument === Instrument::RecordOne && ! $changesOnlyComment
            && $item->id !== $state['next']?->id && $item->id !== $state['last']?->id) {
            throw ValidationException::withMessages(['mark' => __('eccd_checklist.errors.mark_order')]);
        }
    }

    // Replaces derived stopping marks when the most recent response changes.
    private function updateStop(EccdEvaluation $draft, EccdItem $item, Collection $items): void
    {
        $remaining = $this->remainingIds($items, $item);
        $this->removeStops($draft, $remaining);

        $limit = config('kidlink.eccd.stop_after_absences');
        $lastIds = $items->where('number', '<=', $item->number)->take(-$limit)->modelKeys();
        $absences = $draft->marks()->whereIn('item_id', $lastIds)->where('mark', Mark::Absent->value)->count();

        if ($absences === $limit && $remaining !== []) {
            $rows = [];
            foreach ($remaining as $id) {
                $rows[] = ['evaluation_id' => $draft->id, 'item_id' => $id, 'mark' => Mark::NotAdministered->value];
            }

            DB::table('eccd_evaluation_items')->insert($rows);
        }
    }

    // Gets the item identifiers that follow the latest response in the domain.
    private function remainingIds(Collection $items, EccdItem $last): array
    {
        return $items->where('number', '>', $last->number)->modelKeys();
    }

    // Clears only derived stops for this domain while preserving manual responses.
    private function removeStops(EccdEvaluation $draft, array $items): void
    {
        $draft->marks()->whereIn('item_id', $items)->where('mark', Mark::NotAdministered->value)->delete();
    }
}
