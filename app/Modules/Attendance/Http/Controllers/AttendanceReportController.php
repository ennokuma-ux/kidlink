<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Actions\AttendanceReports;
use App\Modules\Attendance\Http\Requests\AttendanceReportRequest;
use Illuminate\Contracts\View\View;

class AttendanceReportController extends Controller
{
    // Shows the printable daily section register.
    public function daily(AttendanceReportRequest $request, AttendanceReports $reports): View
    {
        return view('attendance.admin.daily', $reports->daily($request->group(), $request->day(), $request->boolean('print')));
    }

    // Shows the printable monthly section and per-child totals.
    public function monthly(AttendanceReportRequest $request, AttendanceReports $reports): View
    {
        return view('attendance.admin.monthly', $reports->monthly($request->group(), $request->month(), $request->boolean('print')));
    }
}
