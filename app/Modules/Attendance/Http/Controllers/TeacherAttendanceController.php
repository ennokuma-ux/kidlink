<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Actions\BrowseAttendance;
use App\Modules\Attendance\Actions\PublishAttendanceSheet;
use App\Modules\Attendance\Actions\SaveAttendanceDraft;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Http\Requests\AttendancePageRequest;
use App\Modules\Attendance\Http\Requests\SaveAttendanceDraftRequest;
use App\Modules\Attendance\Http\Requests\SubmitAttendanceSheetRequest;
use App\Modules\Attendance\Models\AttendanceSheet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TeacherAttendanceController extends Controller
{
    // Opens the recording screen or the locked sheet for the selected day.
    public function index(AttendancePageRequest $request, BrowseAttendance $browse): View|RedirectResponse
    {
        $data = $browse->day($request->user(), $request->integer('section') ?: null, $request->day(), $request->validated('search') ?? '');
        $sheet = $data['sheet'] ?? null;

        return $sheet?->status === SheetStatus::Submitted
            ? to_route('teacher.attendance.sheets.show', $sheet)
            : view('teacher.attendance', $data);
    }

    // Persists the current roster page as a draft and returns to it or opens review.
    public function save(SaveAttendanceDraftRequest $request, SaveAttendanceDraft $save): RedirectResponse
    {
        $sheet = $save->execute($request->user(), $request->integer('section_id'), $request->day(), $request->marks(), $request->integer('revision'));

        return $request->boolean('review')
            ? to_route('teacher.attendance.sheets.review', $sheet)
            : to_route('teacher.attendance.index', array_filter([
                'section' => $sheet->section_id, 'date' => $sheet->date->toDateString(),
                'search' => $request->validated('search'), 'page' => $request->validated('page'),
            ]))->with('success', __('attendance.saved'));
    }

    // Shows the monthly sheet history and legacy entries for the worker.
    public function history(AttendancePageRequest $request, BrowseAttendance $browse): View
    {
        return view('attendance.teacher.history', $browse->history($request->user(), $request->month(), $request->validated()));
    }

    // Shows the published, read-only sheet and its current correction states.
    public function show(AttendancePageRequest $request, AttendanceSheet $sheet, BrowseAttendance $browse): View
    {
        return view('attendance.teacher.submitted', [
            'sheet' => $sheet,
            'records' => $browse->submitted($sheet, $request->validated('age_group')),
            'counts' => $sheet->records()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    // Previews the saved draft and the consequences of submitting it.
    public function review(AttendancePageRequest $request, AttendanceSheet $sheet, PublishAttendanceSheet $publish): View
    {
        return view('attendance.teacher.review', $publish->review($request->user(), $sheet));
    }

    // Publishes the confirmed review and redirects to the resulting locked sheet.
    public function submit(SubmitAttendanceSheetRequest $request, AttendanceSheet $sheet, PublishAttendanceSheet $publish): RedirectResponse
    {
        $publish->submit($request->user(), $sheet, $request->validated('review_token'));

        return to_route('teacher.attendance.sheets.show', $sheet)->with('success', __('attendance.submitted'));
    }
}
