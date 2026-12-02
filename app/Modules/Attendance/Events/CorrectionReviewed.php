<?php

namespace App\Modules\Attendance\Events;

use App\Modules\Attendance\Models\AttendanceCorrection;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class CorrectionReviewed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    // Carries the changed record to listeners after commit.
    public function __construct(public AttendanceCorrection $correction, public int $actorId) {}
}
