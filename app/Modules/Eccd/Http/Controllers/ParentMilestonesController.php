<?php

namespace App\Modules\Eccd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Eccd\Http\Requests\BrowseEccdRequest;
use App\Modules\Eccd\Services\EccdChildProgress;
use App\Modules\Eccd\Services\EccdHistory;
use Illuminate\Contracts\View\View;

class ParentMilestonesController extends Controller
{
    // Shows only published results and legacy observations for the parent's selected child.
    public function index(BrowseEccdRequest $request, EccdHistory $history, EccdChildProgress $progress): View
    {
        $available = Student::forGuardianLogin($request->user()->id)->where('is_active', true)->orderBy('first_name')->orderBy('id');
        $selected = $request->validated('child_id');
        $child = $selected === null ? (clone $available)->first() : (clone $available)->findOrFail($selected);
        $children = $available->paginate(config('kidlink.eccd.page_size'), pageName: 'children_page')->withQueryString();
        return view('parent.milestones', [
            'child' => $child,
            'children' => $children,
            'legacy' => $child === null ? null : $history->legacy($child),
            'progress' => $child === null ? null : $progress->forChild($child),
        ]);
    }
}
