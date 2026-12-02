<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Actions\ReadParentAttendance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    // Preserves the parent child selector and displays that child's published attendance.
    public function index(Request $request, ReadParentAttendance $read): View|RedirectResponse
    {
        $children = $request->user()->activeChildren();
        if ($children->isEmpty()) {
            return to_route('parent.dashboard')->with('info', __('parent_ui.no_child_selected'));
        }

        $child = $children->where('id', $request->query('child_id'))->first() ?? $children->first();

        return view('parent.attendance', compact('children', 'child') + $read->execute($child, $request->query('month')));
    }
}
