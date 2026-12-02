<?php

namespace App\Modules\Eccd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Eccd\Actions\ReopenEccdEvaluation;
use App\Modules\Eccd\Http\Requests\ReopenEccdRequest;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdSchedule;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AdminEccdController extends Controller
{
    // Lists active sections or opens a single section's assessment overview.
    public function index(ActiveSchoolYear $years, EccdSchedule $schedule, ?Section $section = null): View
    {
        $year = $years->get();
        abort_if($section !== null && $section->school_year_id !== $year?->id, 404);

        return view('eccd.overview', [
            'year' => $year,
            'section' => $section,
            'sections' => $section === null ? $year?->sections()->orderBy('name')->orderBy('id')->paginate(config('kidlink.eccd.page_size')) : null,
            'roster' => $section === null ? null : $schedule->section($section),
        ]);
    }

    // Records the Super Admin's correction reason and returns to the assessment history.
    public function reopen(ReopenEccdRequest $request, EccdEvaluation $evaluation, ReopenEccdEvaluation $reopen): RedirectResponse
    {
        $reopen->execute($request->user(), $evaluation, $request->validated('reason'));

        return redirect()->route('children.eccd', $evaluation->student_id)->with('success', __('eccd_checklist.reopened'));
    }
}
