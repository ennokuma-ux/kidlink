<?php

namespace App\Modules\SchoolYear\Http\Controllers;

use App\Modules\SchoolYear\Actions\ActivateSchoolYear;
use App\Modules\SchoolYear\Actions\CloseSchoolYear;
use App\Modules\SchoolYear\Actions\CreateSchoolYear;
use App\Modules\SchoolYear\Http\Requests\CreateSchoolYearRequest;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Support\AcademicYear;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SchoolYearController
{
    // Lists school years and supplies the suggested label and dates for a new draft.
    public function index(): View
    {
        $label = AcademicYear::current();
        $dates = AcademicYear::parse($label);

        return view('admin.school-years.index', [
            'years' => SchoolYear::query()->orderByDesc('starts_on')->orderByDesc('id')->paginate(config('kidlink.school_year.page_size')),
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
            'sections' => $schoolYear->sections()->with('teacher:id,first_name,last_name,is_active')->orderBy('name')
                ->paginate($pageSize, pageName: 'sections_page')->withQueryString()->fragment('sections'),
            'calendar' => $schoolYear->calendarDays()->orderBy('date')->orderBy('title')
                ->paginate($pageSize, pageName: 'calendar_page')->withQueryString()->fragment('calendar'),
        ] + $closure->pending($schoolYear));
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
