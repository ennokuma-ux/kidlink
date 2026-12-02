<?php

namespace App\Modules\SchoolYear\Http\Controllers;

use App\Modules\SchoolYear\Actions\ManageCalendarDays;
use App\Modules\SchoolYear\Http\Requests\SaveCalendarDayRequest;
use App\Modules\SchoolYear\Models\SchoolCalendarDay;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CalendarDayController
{
    // Displays the form for a new or existing calendar exception.
    public function form(SchoolYear $schoolYear, ?SchoolCalendarDay $calendarDay = null): View
    {
        abort_unless($schoolYear->isEditable(), 403, __('school_year.errors.closed_read_only'));

        return view('admin.school-years.calendar-form', ['year' => $schoolYear, 'day' => $calendarDay]);
    }

    // Saves a calendar exception and returns to the school-year calendar.
    public function save(SaveCalendarDayRequest $request, ManageCalendarDays $action, SchoolYear $schoolYear, ?SchoolCalendarDay $calendarDay = null): RedirectResponse
    {
        $action->save($request->user(), $schoolYear, $request->validated(), $calendarDay);

        return $this->toCalendar($schoolYear, __('school_year.messages.calendar_saved'));
    }

    // Removes a calendar exception and returns to the school-year calendar.
    public function destroy(Request $request, ManageCalendarDays $action, SchoolYear $schoolYear, SchoolCalendarDay $calendarDay): RedirectResponse
    {
        $action->delete($request->user(), $schoolYear, $calendarDay);

        return $this->toCalendar($schoolYear, __('school_year.messages.calendar_deleted'));
    }

    // Returns the administrator to the list of calendar exceptions for this year.
    private function toCalendar(SchoolYear $schoolYear, string $message): RedirectResponse
    {
        return redirect()->route('admin.school-years.show', $schoolYear)->withFragment('calendar')->with('success', $message);
    }
}
