<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Actions\AttendanceReports;
use App\Modules\Attendance\Http\Requests\AttendancePageRequest;
use Illuminate\Contracts\View\View;

class AttendanceReportController extends Controller
{
    // Shows the printable daily section register.
    public function daily(AttendancePageRequest $request, AttendanceReports $reports): View
    {
        return view('attendance.admin.daily', $reports->daily($request->integer('section') ?: null, $request->day()));
    }

    // Shows the printable monthly section and per-child totals.
    public function monthly(AttendancePageRequest $request, AttendanceReports $reports): View
    {
        return view('attendance.admin.monthly', $reports->monthly($request->integer('section') ?: null, $request->month()));
    }
}
