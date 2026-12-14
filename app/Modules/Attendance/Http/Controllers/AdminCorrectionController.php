<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Actions\ListAttendanceCorrections;
use App\Modules\Attendance\Actions\ReviewAttendanceCorrection;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Http\Requests\CorrectionQueueRequest;
use App\Modules\Attendance\Http\Requests\ReviewCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceCorrection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AdminCorrectionController extends Controller
{
    // Shows the Super Admin the filtered queue of correction requests.
    public function index(CorrectionQueueRequest $request, ListAttendanceCorrections $list): View
    {
        $filters = $request->validated();

        return view('attendance.admin.corrections', [
            'corrections' => $list->execute($filters),
            'counts' => $list->counts($filters),
            'filters' => $filters,
        ]);
    }

    // Approves a proposal and applies it to the published attendance record.
    public function approve(ReviewCorrectionRequest $request, AttendanceCorrection $correction, ReviewAttendanceCorrection $review): RedirectResponse
    {
        $review->execute($request->user(), $correction, CorrectionStatus::Approved, $request->validated('review_note'));

        return back()->with('success', __('attendance.correction_approved'));
    }

    // Rejects a proposal and records the decision.
    public function reject(ReviewCorrectionRequest $request, AttendanceCorrection $correction, ReviewAttendanceCorrection $review): RedirectResponse
    {
        $review->execute($request->user(), $correction, CorrectionStatus::Rejected, $request->validated('review_note'));

        return back()->with('success', __('attendance.correction_rejected'));
    }
}
