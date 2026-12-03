<?php

namespace App\Modules\SchoolYear\Http\Controllers;

use App\Modules\SchoolYear\Actions\SaveAssessmentTerms;
use App\Modules\SchoolYear\Http\Requests\SaveAssessmentTermsRequest;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Http\RedirectResponse;

class AssessmentTermController
{
    // Updates the three terms and returns to the school year's term settings.
    public function __invoke(SaveAssessmentTermsRequest $request, SchoolYear $schoolYear, SaveAssessmentTerms $terms): RedirectResponse
    {
        $terms->execute($request->user(), $schoolYear, $request->validated('terms'));

        return redirect()->to(route('admin.school-years.show', $schoolYear).'#assessment-terms')
            ->with('success', __('eccd_terms.saved'));
    }
}
