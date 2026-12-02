<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Modules\Attendance\Actions\RequestAttendanceCorrection;
use App\Modules\Attendance\Http\Requests\AttendanceCorrectionRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TeacherCorrectionController extends Controller
{
    // Shows the current published mark and its paginated correction history.
    public function show(Attendance $attendance): View
    {
        return view('attendance.teacher.correction', [
            'record' => $attendance->loadMissing('student'),
            'hasPending' => $attendance->corrections()->pending()->exists(),
            'history' => $attendance->corrections()->with(['requester', 'reviewer'])->latest('id')
                ->paginate(config('kidlink.attendance.history_page_size')),
        ]);
    }

    // Files a correction proposal and returns to the record's history.
    public function store(AttendanceCorrectionRequest $request, Attendance $attendance, RequestAttendanceCorrection $correction): RedirectResponse
    {
        $correction->execute($request->user(), $attendance, $request->validated());

        return to_route('teacher.attendance.corrections.show', $attendance)->with('success', __('attendance.correction_requested'));
    }
}
