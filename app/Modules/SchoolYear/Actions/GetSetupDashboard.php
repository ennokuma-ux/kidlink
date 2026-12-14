<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\CenterSettings;
use App\Support\Navigation\BadgeCounts;
use App\Support\Navigation\PendingAccountRequests;

class GetSetupDashboard
{
    // Receives the services that supply the checklist and pending request count.
    public function __construct(
        private ActiveSchoolYear $activeSchoolYear,
        private CenterSettings $settings,
        private BadgeCounts $badges,
    ) {}

    // Reads the setup checklist and summarizes the active year.
    public function execute(User $actor): array
    {
        $year = $this->activeSchoolYear->get();
        $sectionCount = $year?->sections()->count() ?? 0;

        return [
            'year' => $year,
            'checklist' => [
                'school_year' => $year !== null,
                'sections' => $sectionCount > 0 && $year->sections()->whereDoesntHave('activeTeacher')->doesntExist(),
                'calendar' => $year?->calendarDays()->exists() ?? false,
                'settings' => $this->settings->hasBeenReviewed(),
                'cdws' => User::activeChildDevelopmentWorkers()->exists(),
            ],
            'sectionCount' => $sectionCount,
            'assignedCdwCount' => $year?->sections()->whereHas('activeTeacher')->distinct()->count('teacher_id') ?? 0,
            'pendingAccountRequests' => $this->badges->count(PendingAccountRequests::class, $actor),
        ];
    }
}
