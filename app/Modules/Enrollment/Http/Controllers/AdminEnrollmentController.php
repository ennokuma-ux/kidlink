<?php

namespace App\Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Enrollment\Actions\ListEnrollments;
use App\Modules\Enrollment\Actions\PlaceUnassignedEnrollments;
use App\Modules\Enrollment\Http\Requests\EnrollmentFilterRequest;
use App\Modules\Enrollment\Http\Requests\PlaceUnassignedRequest;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AdminEnrollmentController extends Controller
{
    // Shows a filterable and paginated intake list for one school year.
    public function index(EnrollmentFilterRequest $request, SchoolYear $schoolYear, ListEnrollments $list): View
    {
        $filters = $request->validated();

        return view('enrollment.admin.index', [
            'year' => $schoolYear,
            'enrollments' => $list->forYear($schoolYear, $filters),
            'sections' => $schoolYear->sections()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    // Shows unresolved legacy enrollment labels without changing them.
    public function needsReview(ListEnrollments $list): View
    {
        return view('enrollment.admin.needs-review', ['students' => $list->needsReview()]);
    }

    // Shows unplaced enrollments and suggested sections for the selected year.
    public function unplaced(SchoolYear $schoolYear, PlaceUnassignedEnrollments $action): View
    {
        return view('enrollment.admin.unplaced', ['year' => $schoolYear, 'enrollments' => $action->page($schoolYear)]);
    }

    // Places checked enrollments in their suggested sections and reports the count.
    public function place(PlaceUnassignedRequest $request, SchoolYear $schoolYear, PlaceUnassignedEnrollments $action): RedirectResponse
    {
        $placed = $action->place($request->user(), $schoolYear, $request->validated('enrollment_ids'));

        return to_route('admin.school-years.enrollments.unplaced', $schoolYear)->with('success', trans_choice('hardening.placed_count', $placed));
    }
}
