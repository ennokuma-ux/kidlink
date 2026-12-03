<?php

namespace App\Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Enrollment\Actions\EnrollChild;
use App\Modules\Enrollment\Actions\ListEnrollments;
use App\Modules\Enrollment\Actions\UpdateEnrollment;
use App\Modules\Enrollment\AgeAtSchoolStart;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\Enrollment\Enums\Eligibility;
use App\Modules\Enrollment\Http\Requests\SaveEnrollmentRequest;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    // Shows the child's enrollment history.
    public function index(Student $student, ListEnrollments $list, ActiveSchoolYear $active): View
    {
        return view('enrollment.history', [
            'student' => $student,
            'enrollments' => $list->forChild($student),
            'activeYear' => $active->get(),
        ]);
    }

    // Shows one previously saved intake and its placement.
    public function show(Student $student, Enrollment $enrollment): View
    {
        $enrollment->load(['schoolYear', 'section']);

        return view('enrollment.show', compact('student', 'enrollment'));
    }

    // Opens the form for the child's current school year and displays any eligibility warning.
    public function create(Request $request, Student $student, ActiveSchoolYear $active, CenterSettings $settings, EnrollmentPlacement $placement): View
    {
        $year = $active->get();
        $center = $settings->values();
        $range = $settings->enrollmentAgeRangeMonths($center);
        $birthDate = $student->date_of_birth->toDateString();
        $eligibility = $year ? AgeAtSchoolStart::eligibility($birthDate, $year->starts_on, ...$range) : null;

        return view('enrollment.edit', [
            'student' => $student, 'enrollment' => null, 'year' => $year, 'center' => $center,
            'sections' => $year ? $this->sections($request, $placement, $year) : collect(),
            'warning' => $eligibility !== null && $eligibility !== Eligibility::Eligible
                ? __('enrollment.errors.eligibility_reason', ['age' => AgeAtSchoolStart::months($birthDate, $year->starts_on), 'min' => $range[0], 'max' => $range[1]])
                : null,
        ]);
    }

    // Saves the intake and returns a CDW to Accounts if the child awaits placement.
    public function store(SaveEnrollmentRequest $request, Student $student, EnrollChild $action): RedirectResponse
    {
        $enrollment = $action->execute(
            $request->user(), $student, $request->safe()->except('school_year_id'),
            $request->filled('school_year_id') ? $request->integer('school_year_id') : null,
        );

        if (! $request->user()->can('view', $student)) {
            return to_route('teacher.accounts.index')->with('success', __('hardening.enrollment_awaiting_placement'));
        }

        return to_route('children.enrollments.show', [$student, $enrollment])->with('success', __('enrollment.saved'));
    }

    // Opens the edit form with the sections of this enrollment's year.
    public function edit(Request $request, Student $student, Enrollment $enrollment, EnrollmentPlacement $placement): View
    {
        $year = $enrollment->schoolYear;
        $sections = $this->sections($request, $placement, $year);

        return view('enrollment.edit', compact('student', 'enrollment', 'year', 'sections'));
    }

    // Saves the staff member's changes and returns to the child when access remains.
    public function update(SaveEnrollmentRequest $request, Student $student, Enrollment $enrollment, UpdateEnrollment $action): RedirectResponse
    {
        $action->execute($request->user(), $student, $enrollment, $request->validated());

        $redirect = $request->user()->can('view', $student->refresh())
            ? to_route('children.enrollments.show', [$student, $enrollment])
            : to_route('teacher.accounts.index');

        return $redirect->with('success', __('enrollment.saved'));
    }

    // Lists only the placements the staff member may select.
    private function sections(Request $request, EnrollmentPlacement $placement, SchoolYear $year): \Illuminate\Support\Collection
    {
        $teacherId = $request->user()->role === 'teacher' ? $request->user()->id : null;

        return $placement->sections($year, $teacherId)->orderBy('name')->get(['id', 'name', 'session', 'age_min_months', 'age_max_months']);
    }
}
