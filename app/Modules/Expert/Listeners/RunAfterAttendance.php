<?php

namespace App\Modules\Expert\Listeners;

use App\Modules\Attendance\Events\AttendanceSubmitted;
use App\Modules\Expert\Actions\RunExpertSystem;

final class RunAfterAttendance
{
    // Runs inference for the children with marks in the published sheet.
    public function handle(AttendanceSubmitted $event): void
    {
        app(RunExpertSystem::class)->fromSheet($event->sheet);
    }
}
