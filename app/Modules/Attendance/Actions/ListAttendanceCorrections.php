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
        $query = $this->matching($filters)->with(['attendance.student', 'attendance.sheet.section', 'requester', 'reviewer']);

        if ($status === null) {
            $query->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [CorrectionStatus::Pending->value]);
        } else {
            $query->where('status', $status);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate(config('kidlink.attendance.history_page_size'))->withQueryString();
    }

    // Counts all status tabs within the current date and child filters.
    public function counts(array $filters): array
    {
        return $this->matching($filters)->toBase()->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')->pluck('total', 'status')->all();
    }

    // Shares date and child name restrictions between the queue and its counts.
    private function matching(array $filters): Builder
    {
        $date = isset($filters['date']) ? CarbonImmutable::parse($filters['date']) : null;
        $search = $filters['search'] ?? null;
        $query = AttendanceCorrection::query();

        if ($date !== null || filled($search)) {
            $query->whereHas('attendance',
                // Applies each supplied filter to the related attendance record.
                fn (Builder $record) => $record->when($date !== null,
                    // Matches the selected day across date and datetime storage.
                    fn (Builder $rows) => $rows->where('date', '>=', $date->toDateString())->where('date', '<', $date->addDay()->toDateString())
                )->when(filled($search),
                    // Looks for the child associated with the record.
                    fn (Builder $rows) => $rows->whereHas('student',
                        // Uses the same name matching as attendance reports.
                        fn (Builder $student) => $this->records->matchingChild($student, $search)
                    )
                )
            );
        }

        return $query;
    }
}
