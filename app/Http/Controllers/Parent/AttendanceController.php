<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Actions\ReadParentAttendance;
use App\Modules\Profiling\ParentChildSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    // Preserves the parent child selector and displays that child's published attendance.
    public function index(Request $request, ReadParentAttendance $read, ParentChildSelection $selection): View|RedirectResponse
    {
        $context = $selection->forRequest($request);
        $child = $context['child'];
        if ($child === null) {
            return to_route('parent.dashboard')->with('info', __('parent_ui.no_child_selected'));
        }

        return view('parent.attendance', $context + $read->execute($child, $request->query('month')));
    }
}
