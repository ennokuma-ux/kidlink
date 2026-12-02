<?php

namespace App\Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Enrollment\Actions\ListEnrollments;
use App\Modules\Enrollment\Http\Requests\EnrollmentFilterRequest;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Contracts\View\View;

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
}
