<?php

namespace App\Modules\Eccd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Eccd\Actions\SaveEccdDetails;
use App\Modules\Eccd\Http\Requests\PreviewEccdRequest;
use App\Modules\Eccd\Http\Requests\SaveEccdDetailsRequest;
use App\Modules\Eccd\Http\Requests\SaveEccdStartRequest;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdAssessmentPlan;
use App\Modules\Eccd\Services\EccdChecklist;
use App\Modules\Eccd\Services\EccdReference;
use App\Modules\SchoolYear\ActiveSchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class EccdDetailsController extends Controller
{
    // Previews the term, age, and instrument before opening the draft details form.
    public function create(PreviewEccdRequest $request, Student $student, ActiveSchoolYear $years, EccdAssessmentPlan $plans, EccdReference $reference): View
    {
        $year = $years->get();
        $date = CarbonImmutable::parse($request->validated('tested_on') ?? CarbonImmutable::today());

        $termId = $request->validated('term_id');

        return view('eccd.start', $plans->preview($student, $date, $year, $termId === null ? null : (int) $termId) + [
            'student' => $student,
            'date' => $date,
            'year' => $year,
            'terms' => $year?->assessmentTerms()->get() ?? collect(),
            'termId' => $termId,
            'noteFields' => $reference->noteFields(),
        ]);
    }

    // Saves an authorized assessment and opens its first checklist domain.
    public function store(SaveEccdDetailsRequest $request, Student $student, SaveEccdDetails $details): RedirectResponse
    {
        $draft = $details->start($request->user(), $student, $request->validated());

        return redirect()->route('eccd.evaluations.checklist', $draft);
    }

    // Opens the profile and examiner fields for an editable draft.
    public function edit(EccdEvaluation $evaluation, EccdReference $reference, EccdChecklist $checklist): View
    {
        return view('eccd.details', [
            'evaluation' => $evaluation,
            'noteFields' => $reference->noteFields(),
            'canChooseStart' => $checklist->canChooseStart($evaluation),
        ]);
    }

    // Updates saved details and their draft revision.
    public function update(SaveEccdDetailsRequest $request, EccdEvaluation $evaluation, SaveEccdDetails $details): RedirectResponse
    {
        $details->update($request->user(), $evaluation, $request->validated());

        return redirect()->route('eccd.evaluations.edit', $evaluation)->with('success', __('eccd_checklist.details_saved'));
    }

    // Saves the initial assessment method without changing the profile snapshot.
    public function startPoint(SaveEccdStartRequest $request, EccdEvaluation $evaluation, SaveEccdDetails $details): RedirectResponse
    {
        $details->updateStart($request->user(), $evaluation, $request->validated('start_point'), (int) $request->validated('revision'));

        return redirect()->back()->with('success', __('eccd_checklist.details_saved'));
    }
}
