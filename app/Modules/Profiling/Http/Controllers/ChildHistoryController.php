<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Attendance\Http\Requests\AttendancePageRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ChildHistoryController extends Controller
{
    // Shows the child's existing attendance history in date order.
    public function attendance(AttendancePageRequest $request, Student $student): View
    {
        $filters = $request->validated();
        $records = $student->attendances()->whereHas('student',
            // Matches the child's current age when browsing this individual history.
            fn (Builder $children) => CdwRecordFilters::age($children, $filters['age_group'] ?? null))
            ->when(isset($filters['section']),
                // Matches the original section for submitted sheets and placement for legacy marks.
                fn (Builder $rows) => $rows->where(
                    // Includes the matching section from either record representation.
                    fn (Builder $matches) => $matches
                        ->whereHas('sheet', fn (Builder $sheet) => $sheet->where('section_id', $filters['section']))
                        ->orWhere(fn (Builder $legacy) => $legacy->whereNull('attendance_sheet_id')
                            ->whereHas('student', fn (Builder $child) => CdwRecordFilters::children($child, $filters)))))
            ->orderByDesc('date')->orderByDesc('id')->paginate(CdwRecordFilters::pageSize())->withQueryString();
        $sections = $request->user()->role === 'teacher' ? CdwRecordFilters::sections($request->user()->id, historical: true) : collect();

        return view('profiling.children.attendance', compact('student', 'records', 'sections'));
    }
}
