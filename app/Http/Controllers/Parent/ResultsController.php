<?php

namespace App\Http\Controllers\Parent;

use App\Games\ParentGameResults;
use App\Http\Controllers\Controller;
use App\Modules\Eccd\Services\EccdParentSummary;
use App\Modules\Profiling\ParentChildSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ResultsController extends Controller
{
    // Lists results and the official scaled profile for the selected linked child.
    public function index(Request $request, ParentChildSelection $selection, ParentGameResults $games, EccdParentSummary $eccd): View|RedirectResponse
    {
        $context = $selection->forRequest($request);
        $child = $context['child'];
        if ($child === null) {
            return to_route('parent.dashboard')->with('info', __('parent_ui.no_child_selected'));
        }

        $assessment = $eccd->latest($child, charts: true);

        return view('parent.results', $context + compact('assessment') + $games->forChild($child, $request->query('game')));
    }
}
