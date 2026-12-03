<?php

namespace App\Modules\Eccd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Eccd\Http\Requests\BrowseEccdRequest;
use App\Modules\Eccd\Services\EccdChildProgress;
use App\Modules\Eccd\Services\EccdHistory;
use App\Modules\Eccd\Services\EccdSchedule;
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
    public function index(BrowseEccdRequest $request, BrowseProfiles $profiles, EccdSchedule $schedule, ActiveSchoolYear $years): View|RedirectResponse
    {
        if ($request->validated('student_id') !== null) {
            $student = Student::query()->findOrFail($request->validated('student_id'));
            Gate::authorize('view', $student);

            return redirect()->route('children.eccd', $student);
        }

        $search = $request->validated('q') ?? '';
        $children = $profiles->children($search, $request->user(), $request->validated());

        return view('eccd.roster', [
            'children' => $children,
            'termStatuses' => $schedule->forStudents($children->getCollection(), $years->get()),
            'sections' => CdwRecordFilters::sections($request->user()->id),
            'search' => $search,
        ]);
    }

    // Shows term obligations, assessment history, and published scores to the child's staff.
    public function show(Student $student, EccdHistory $history, ActiveSchoolYear $years, RecommendationQueries $expert, EccdSchedule $schedule, EccdChildProgress $progress): View
    {
        $year = $years->get();

        return view('eccd.child', [
            'student' => $student,
            'evaluations' => $history->evaluations($student),
            'legacy' => $history->legacy($student),
            'year' => $year,
            'termStatuses' => $schedule->forStudents($student->newCollection([$student]), $year)[$student->id] ?? [],
            'progress' => $progress->forChild($student),
            'recommendations' => $expert->browse(auth()->user(), ['student' => $student->id]),
        ]);
    }
}
