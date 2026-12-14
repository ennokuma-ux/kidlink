<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\Attendance\Actions\DashboardAttendance;
use App\Modules\Audit\ListAuditLogs;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Expert\Services\RecommendationQueries;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\CenterSettings;
use App\Support\Navigation\BadgeCounts;
use App\Support\Navigation\PendingAccountRequests;
use App\Support\Navigation\PendingCorrections;

class GetSetupDashboard
{
    // Receives the services that supply the checklist and pending request count.
    public function __construct(
        private ActiveSchoolYear $activeSchoolYear,
        private CenterSettings $settings,
        private BadgeCounts $badges,
        private DashboardAttendance $attendance,
        private RecommendationQueries $recommendations,
        private ListAuditLogs $audit,
    ) {}

    // Reads the setup checklist and summarizes the active year.
    public function execute(User $actor): array
    {
        $year = $this->activeSchoolYear->get();
        $sectionCount = $year?->sections()->count() ?? 0;

        $recommendations = $this->recommendations->dashboard($actor);

        return [
            'enrolledCount' => $year?->enrollments()->where('status', EnrollmentStatus::Continuing->value)->count() ?? 0,
            'todayAttendance' => $this->attendance->today($year?->id),
            'weeklyAttendance' => $this->attendance->week($year?->id),
            'pendingCorrectionCount' => $this->badges->count(PendingCorrections::class, $actor),
            'recentCorrections' => $this->attendance->recentCorrections(),
            'pendingRecommendationCount' => $recommendations['pending'],
            'activeRuleCount' => $recommendations['active_rules'],
            'topRules' => $recommendations['rules'],
            'recentAudit' => $this->audit->recent(),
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
