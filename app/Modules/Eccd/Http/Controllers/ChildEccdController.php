<?php

namespace App\Modules\Eccd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Eccd\Http\Requests\BrowseEccdRequest;
use App\Modules\Eccd\Services\EccdHistory;
use App\Modules\Expert\Services\RecommendationQueries;
use App\Modules\Profiling\Actions\BrowseProfiles;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\SchoolYear\ActiveSchoolYear;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ChildEccdController extends Controller
{
    // Redirects an old child bookmark or opens the CDW's paginated ECCD roster.
    public function index(BrowseEccdRequest $request, BrowseProfiles $profiles): View|RedirectResponse
    {
        if ($request->validated('student_id') !== null) {
            $student = Student::query()->findOrFail($request->validated('student_id'));
            Gate::authorize('view', $student);

            return redirect()->route('children.eccd', $student);
        }

        $search = $request->validated('q') ?? '';

        return view('eccd.roster', [
            'children' => $profiles->children($search, $request->user(), $request->validated()),
            'sections' => CdwRecordFilters::sections($request->user()->id),
            'search' => $search,
        ]);
    }

    // Shows official assessments and legacy observations without creating any rows.
    public function show(Student $student, EccdHistory $history, ActiveSchoolYear $years, RecommendationQueries $expert): View
    {
        return view('eccd.child', [
            'student' => $student,
            'evaluations' => $history->evaluations($student),
            'legacy' => $history->legacy($student),
            'year' => $years->get(),
            'recommendations' => $expert->browse(auth()->user(), ['student' => $student->id]),
        ]);
    }
}
