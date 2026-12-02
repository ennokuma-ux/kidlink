<?php

namespace App\Modules\Attendance\Events;

use App\Modules\Attendance\Models\AttendanceSheet;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttendanceSubmitted implements ShouldDispatchAfterCommit
{
    use Dispatchable;
    use SerializesModels;

    // Carries the newly published sheet after its transaction commits.
    public function __construct(public readonly AttendanceSheet $sheet) {}
}
