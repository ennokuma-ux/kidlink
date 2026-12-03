<?php

namespace App\Modules\Attendance\Actions;

use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceDraftMark;
use App\Modules\Attendance\Models\AttendanceSheet;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class AttendanceMarks
{
    // Excludes children with published attendance on this date, including pre-sheet records.
    public function recordable(Builder $roster, CarbonImmutable $date): Builder
    {
        return (clone $roster)->whereDoesntHave('attendances', fn (Builder $rows) => $rows
            ->where('date', '>=', $date->toDateString())
            ->where('date', '<', $date->addDay()->toDateString()));
    }

    // Selects the saved draft marks that still belong to the eligible roster.
    public function eligible(AttendanceSheet $sheet, Builder $roster): Builder
    {
        return AttendanceDraftMark::query()->where('attendance_sheet_id', $sheet->id)
            ->whereIn('attendance_draft_marks.student_id', (clone $roster)->select('students.id'));
    }

    // Validates the supporting details and keeps only the values that apply to the selected mark.
    public function values(AttendanceStatus $status, array $input, string $cutoff, string $prefix = '', ?string $proof = null): array
    {
        $arrival = $status === AttendanceStatus::Late ? ($input['arrival_time'] ?? null) : null;
        $reason = $status === AttendanceStatus::Excused ? ($input['reason'] ?? null) : null;

        if ($status === AttendanceStatus::Late && ($arrival === null || $arrival <= $cutoff)) {
            throw ValidationException::withMessages([
                $prefix.'arrival_time' => $arrival === null
                    ? __('attendance.errors.arrival_required')
                    : __('attendance.errors.cutoff', ['time' => $cutoff]),
            ]);
        }

        if ($status === AttendanceStatus::Excused && blank($reason)) {
            throw ValidationException::withMessages([$prefix.'reason' => __('attendance.errors.reason_required')]);
        }

        if ($status === AttendanceStatus::Excused && $proof === null && config('kidlink.attendance.excused_proof_required')) {
            throw ValidationException::withMessages([$prefix.'proof' => __('attendance.errors.proof_required')]);
        }

        return [
            'proof_path' => $status === AttendanceStatus::Excused ? $proof : null,
            'status' => $status->value,
            'arrival_time' => $arrival !== null ? $arrival.':00' : null,
            'reason' => $reason,
        ];
    }
}
