<?php

namespace App\Modules\SchoolYear\Http\Controllers;

use App\Modules\SchoolYear\Actions\ActivateSchoolYear;
use App\Modules\SchoolYear\Actions\CloseSchoolYear;
use App\Modules\SchoolYear\Actions\CreateSchoolYear;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\SchoolYear\ActiveSchoolYear;
use Illuminate\Database\Eloquent\Builder;
use App\Modules\SchoolYear\Http\Requests\CreateSchoolYearRequest;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Support\AcademicYear;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SchoolYearController
{
    // Lists school years and supplies the suggested label and dates for a new draft.
    public function index(ActiveSchoolYear $activeSchoolYear): View
    {
        $label = AcademicYear::current();
        $dates = AcademicYear::parse($label);

        $active = $activeSchoolYear->get();
        $pageSize = config('kidlink.school_year.page_size');

        return view('admin.school-years.index', [
            'years' => SchoolYear::query()->withCount(['sections', 'enrollments'])->orderByDesc('starts_on')->orderByDesc('id')->paginate($pageSize),
            'active' => $active,
            'terms' => $active?->assessmentTerms()->get() ?? collect(),
            'sections' => $active ? $this->sections($active)->limit($pageSize)->get() : collect(),
            'calendar' => $active?->calendarDays()->where('date', '>=', today()->toDateString())
                ->orderBy('date')->orderBy('title')->limit($pageSize)->get() ?? collect(),
            'defaultLabel' => $label,
            'defaultStart' => $dates['start'].'-'.config('kidlink.school_year.starts_on'),
            'defaultEnd' => $dates['end'].'-'.config('kidlink.school_year.ends_on'),
        ]);
    }

    // Shows the selected year's sections, calendar, and any unfinished work.
    public function show(SchoolYear $schoolYear, CloseSchoolYear $closure): View
    {
        $pageSize = config('kidlink.school_year.page_size');

        return view('admin.school-years.show', [
            'year' => $schoolYear,
            'terms' => $schoolYear->assessmentTerms()->get(),
            'sections' => $this->sections($schoolYear)
                ->paginate($pageSize, pageName: 'sections_page')->withQueryString()->fragment('sections'),
            'calendar' => $schoolYear->calendarDays()->orderBy('date')->orderBy('title')
                ->paginate($pageSize, pageName: 'calendar_page')->withQueryString()->fragment('calendar'),
        ] + $closure->pending($schoolYear));
    }

    // Loads classroom enrollment counts and assigned workers in bounded lists.
    private function sections(SchoolYear $year): Builder
    {
        return $year->sections()->getQuery()->with('teacher:id,first_name,last_name,is_active')->withCount([
            'enrollments' =>
                // Counts only children who still belong to the classroom roster.
                fn (Builder $enrollments) => $enrollments->where('status', EnrollmentStatus::Continuing->value),
        ])->orderBy('name')->orderBy('id');
    }

    // Creates a draft from the validated school-year form.
    public function store(CreateSchoolYearRequest $request, CreateSchoolYear $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated());

        return redirect()->route('admin.school-years.index')->with('success', __('school_year.messages.created'));
    }

    // Activates the selected draft.
    public function activate(Request $request, SchoolYear $schoolYear, ActivateSchoolYear $action): RedirectResponse
    {
        $action->execute($request->user(), $schoolYear);

        return redirect()->route('admin.school-years.index')->with('success', __('school_year.messages.activated'));
    }

    // Closes the selected active year.
    public function close(Request $request, SchoolYear $schoolYear, CloseSchoolYear $action): RedirectResponse
    {
        $action->execute($request->user(), $schoolYear);

        return redirect()->route('admin.school-years.index')->with('success', __('school_year.messages.closed'));
    }
}
