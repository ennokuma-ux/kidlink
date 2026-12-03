<?php

namespace App\Modules\Attendance\Models;

use App\Models\Attendance;
use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Enums\CorrectionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrection extends Model
{
    protected $fillable = [
        'requested_by', 'from_status', 'to_status', 'from_arrival_time', 'to_arrival_time', 'reason', 'from_proof_path', 'proof_path',
        'status', 'reviewed_by', 'reviewed_at', 'review_note',
    ];

    protected $attributes = ['status' => CorrectionStatus::Pending->value];

    protected $casts = [
        'from_status' => AttendanceStatus::class,
        'to_status' => AttendanceStatus::class,
        'status' => CorrectionStatus::class,
        'reviewed_at' => 'immutable_datetime',
    ];

    // Finds the record considered for correction.
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    // Finds the CDW who filed the correction.
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    // Finds the Super Admin who decided the correction.
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // Selects corrections still awaiting a decision.
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', CorrectionStatus::Pending->value);
    }
}
