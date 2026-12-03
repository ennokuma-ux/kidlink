<?php

namespace App\Models;

use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceSheet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendance';

    protected $fillable = [
        'student_id',
        'date',
        'status',
        'marked_by',
        'attendance_sheet_id',
        'arrival_time',
        'reason',
        'proof_path',
        'corrected_at',
    ];

    protected $casts = [
        'date' => 'date',
        'corrected_at' => 'immutable_datetime',
    ];

    // Calculates the percentage attended, counting late arrivals and excluding excused days.
    public static function rate(int $present, int $late, int $absent): int
    {
        $counted = $present + $late + $absent;

        return $counted > 0 ? (int) round((($present + $late) / $counted) * 100) : 0;
    }

    // Limits official attendance to published sheets, optionally in one school year.
    public function scopeSubmitted(Builder $query, ?int $schoolYearId = null): Builder
    {
        return $query->whereHas('sheet',
            // Filters by published status and the requested school year.
            fn (Builder $sheet) => $sheet->submitted()->when($schoolYearId !== null,
                // Applies the year restriction only when supplied.
                fn (Builder $scoped) => $scoped->where('school_year_id', $schoolYearId)));
    }

    // Finds the child whose attendance was recorded.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Finds the original marker of the attendance record.
    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    // Finds the submitted sheet when the record was created by the sheet workflow.
    public function sheet(): BelongsTo
    {
        return $this->belongsTo(AttendanceSheet::class, 'attendance_sheet_id');
    }

    // Lists all proposed and decided corrections for the original record.
    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    // Finds the most recent correction request and its current state.
    public function latestCorrection(): HasOne
    {
        return $this->hasOne(AttendanceCorrection::class)->latestOfMany();
    }

    // Returns the status enum without changing existing attendance readers' string values.
    public function recordedStatus(): AttendanceStatus
    {
        return AttendanceStatus::from($this->status);
    }

    // Captures the attendance values preserved in correction audit entries.
    public function correctionSnapshot(): array
    {
        return $this->only(['status', 'arrival_time', 'reason', 'proof_path', 'corrected_at']);
    }
}
