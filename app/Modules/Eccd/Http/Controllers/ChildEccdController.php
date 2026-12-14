<?php

namespace App\Modules\Eccd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Http\Requests\BrowseEccdRequest;
use App\Modules\Eccd\Services\CurrentTermChecklists;
use App\Modules\Eccd\Services\EccdChildProgress;
use App\Modules\Eccd\Services\EccdHistory;
use App\Modules\Eccd\Services\EccdSchedule;
use App\Modules\Expert\Services\RecommendationQueries;
use App\Modules\Profiling\Actions\BrowseProfiles;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\SchoolYear\ActiveSchoolYear;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ChildEccdController extends Controller
{
    // Opens the scoped ECCD roster and chart selection or redirects a bookmarked child link.
    public function index(BrowseEccdRequest $request, BrowseProfiles $profiles, EccdSchedule $schedule, ActiveSchoolYear $years, CurrentTermChecklists $checklists, ChildAccess $access): View|RedirectResponse
    {
        if ($request->validated('student_id') !== null) {
            $student = Student::query()->findOrFail($request->validated('student_id'));
            Gate::authorize('view', $student);

            return redirect()->route('children.eccd', $student);
        }

        $search = $request->validated('q') ?? '';
        $children = $profiles->children($search, $request->user(), $request->validated());
        $year = $years->get();
        $date = today()->toDateString();
        $term = $checklists->term($year, $date);
        $currentChecklists = $checklists->forPage($term, $children->getCollection(), $date);
        $chartChild = $request->filled('chart_child')
            ? $access->forCdw($request->user())->where('is_active', true)->findOrFail($request->integer('chart_child'))
            : $children->firstWhere('id', $currentChecklists->firstWhere('status', EvaluationStatus::Finalized)?->student_id);

        return view('eccd.roster', [
            'children' => $children,
            'termStatuses' => $schedule->forStudents($children->getCollection(), $year),
            'term' => $term,
            'currentChecklists' => $currentChecklists,
            'domains' => $checklists->domains(),
            'chartChild' => $chartChild,
            'scoreProfile' => $checklists->scoreProfile($term, $chartChild, $date),
            'rosterFilters' => $request->safe()->except(['student_id', 'child_id', 'chart_child']),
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
