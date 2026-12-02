<?php

namespace App\Modules\Attendance\Actions;

use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListAttendanceCorrections
{
    // Receives the child name search used for attendance records.
    public function __construct(private AttendanceRecordAccess $records) {}

    // Finds correction proposals by status, attendance date or child name with pending entries first.
    public function execute(array $filters): LengthAwarePaginator
    {
        $status = $filters['status'] ?? null;
        $date = isset($filters['date']) ? CarbonImmutable::parse($filters['date']) : null;
        $search = $filters['search'] ?? null;
        $query = AttendanceCorrection::query()->with(['attendance.student', 'attendance.sheet.section', 'requester', 'reviewer']);

        if ($date !== null || filled($search)) {
            $query->whereHas('attendance', fn (Builder $record) => $record
                ->when($date !== null, fn (Builder $rows) => $rows
                    ->where('date', '>=', $date->toDateString())->where('date', '<', $date->addDay()->toDateString()))
                ->when(filled($search), fn (Builder $rows) => $rows->whereHas('student',
                    fn (Builder $student) => $this->records->matchingChild($student, $search))));
        }

        if ($status === null) {
            $query->orderByRaw("CASE WHEN status = '".CorrectionStatus::Pending->value."' THEN 0 ELSE 1 END");
        } else {
            $query->where('status', $status);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate(config('kidlink.attendance.history_page_size'))->withQueryString();
    }
}
