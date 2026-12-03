<?php

namespace App\Modules\Eccd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Eccd\Actions\FinalizeEccdEvaluation;
use App\Modules\Eccd\Actions\MarkEccdItem;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Http\Requests\EccdDraftRequest;
use App\Modules\Eccd\Http\Requests\FinalizeEccdRequest;
use App\Modules\Eccd\Http\Requests\MarkEccdItemRequest;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdItem;
use App\Modules\Eccd\Services\EccdChecklist;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class EccdChecklistController extends Controller
{
    // Opens the selected domain and shows progress across the entire saved draft.
    public function show(EccdEvaluation $evaluation, EccdChecklist $checklist, ?string $domain = null): View
    {
        $tabs = $checklist->tabs($evaluation);
        $active = $domain === null ? $tabs->first() : $tabs->get($domain);
        abort_if($active === null, 404);

        return view('eccd.checklist', compact('evaluation', 'tabs', 'active') + [
            'current' => $checklist->state($evaluation, $active),
            'items' => $checklist->page($active),
            'canChooseStart' => $checklist->canChooseStart($evaluation),
        ]);
    }

    // Records a response and brings the next item or stop notice into view.
    public function mark(MarkEccdItemRequest $request, EccdEvaluation $evaluation, EccdItem $item, MarkEccdItem $marks, EccdChecklist $checklist): RedirectResponse
    {
        $state = $marks->save($request->user(), $evaluation, $item, Mark::from($request->validated('mark')),
            $request->validated('comment'), (int) $request->validated('revision'));
        $target = $evaluation->instrument === Instrument::RecordOne ? ($state['next'] ?? $item) : $item;
        $anchor = $state['stopped'] ? 'domain-stop' : 'item-'.$target->id;

        return redirect()->route('eccd.evaluations.checklist', [$evaluation, $item->domain->key, 'page' => $checklist->pageFor($target)])
            ->withFragment($anchor)->with('success', __('eccd_checklist.mark_saved'));
    }

    // Undoes the domain's last response and returns to the restored item.
    public function undo(EccdDraftRequest $request, EccdEvaluation $evaluation, EccdItem $item, MarkEccdItem $marks, EccdChecklist $checklist): RedirectResponse
    {
        $marks->undo($request->user(), $evaluation, $item, (int) $request->validated('revision'));

        return redirect()->route('eccd.evaluations.checklist', [$evaluation, $item->domain->key, 'page' => $checklist->pageFor($item)])
            ->withFragment('item-'.$item->id)->with('success', __('eccd_checklist.mark_removed'));
    }

    // Shows incomplete items and issues a confirmation for a complete draft.
    public function review(EccdEvaluation $evaluation, EccdChecklist $checklist): View
    {
        $progress = $checklist->progress($evaluation);
        $token = $checklist->isComplete($progress) ? $checklist->token($evaluation) : null;

        return view('eccd.review', compact('evaluation', 'progress', 'token') + ['pageSize' => $checklist->pageSize()]);
    }

    // Finalizes the reviewed evaluation and opens its score summary.
    public function finalize(FinalizeEccdRequest $request, EccdEvaluation $evaluation, FinalizeEccdEvaluation $finalize): RedirectResponse
    {
        $finalize->execute($request->user(), $evaluation, $request->validated('review_token'));

        return redirect()->route('eccd.evaluations.results', $evaluation)->with('success', __('eccd_checklist.finalized_flash'));
    }
}
