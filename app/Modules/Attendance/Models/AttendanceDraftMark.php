<?php

namespace App\Modules\Attendance\Models;

use App\Models\Student;
use App\Modules\Attendance\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceDraftMark extends Model
{
    protected $fillable = ['student_id', 'status', 'arrival_time', 'reason', 'proof_path'];

    protected $casts = ['status' => AttendanceStatus::class];

    // Finds the child whose mark is still provisional.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
