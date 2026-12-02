<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\CenterSettings;

class GetSetupDashboard
{
    // Receives the services that supply the year and settings review state.
    public function __construct(private ActiveSchoolYear $activeSchoolYear, private CenterSettings $settings) {}

    // Reads the setup checklist and summarizes the active year.
    public function execute(): array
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
            'studentCount' => $year ? Student::query()->where('academic_year', $year->label)->count() : 0,
            'pendingAccountRequests' => AccountRequest::query()->where('status', 'pending')->count(),
        ];
    }
}
