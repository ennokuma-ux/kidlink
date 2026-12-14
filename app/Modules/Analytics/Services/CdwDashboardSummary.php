<?php

namespace App\Modules\Analytics\Services;

use App\Games\AssignedGameOverview;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\User;
use App\Modules\Activities\ActivitySchedule;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Eccd\Services\CurrentTermChecklists;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\Notifications\Services\AnnouncementAudiences;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Support\Navigation\PendingRecommendations;
use Illuminate\Database\Eloquent\Builder;

final class CdwDashboardSummary
{
    // Uses the same scoped enrollment, checklist, game and announcement queries as the CDW workflows.
    public function __construct(
        private ActiveSchoolYear $years,
        private EnrollmentPlacement $placements,
        private CurrentTermChecklists $checklists,
        private ActivitySchedule $schedule,
        private AssignedGameOverview $assignments,
        private PendingRecommendations $recommendations,
        private AnnouncementAudiences $announcements,
    ) {}

    // Builds live dashboard counts and bounded lists independently of the analytics filters.
    public function forCdw(User $worker): array
    {
        $today = today();
        $date = $today->toDateString();
        $year = $this->years->get();
        $roster = $this->placements->cdwRoster($worker, $year, $date);
        $learners = (clone $roster)->count();
        $term = $this->checklists->term($year, $date);
        $queue = (clone $roster)->with('currentEnrollment.section')->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->paginate(config('kidlink.dashboard.cdw_queue_page_size'), pageName: 'checklists_page')
            ->withQueryString()->fragment('cdw-checklist-queue');
        $attendance = $year === null ? collect() : Attendance::submitted($year->id)->whereDate('date', $date)
            ->whereIn('student_id', (clone $roster)->select('students.id'))
            ->whereHas('sheet.section',
                // Confines the daily totals to submitted sheets owned by the worker.
                fn (Builder $sections) => $sections->where('teacher_id', $worker->id))
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $week = $this->schedule->week($date);

        return [
            'learners' => $learners,
            'present' => (int) $attendance->get(AttendanceStatus::Present->value) + (int) $attendance->get(AttendanceStatus::Late->value),
            'absent' => (int) $attendance->get(AttendanceStatus::Absent->value),
            'excused' => (int) $attendance->get(AttendanceStatus::Excused->value),
            'term' => $term,
            'completed' => $term === null ? 0 : $this->checklists->finalizedCount($term, $roster, $date),
            'queue' => $queue,
            'checklists' => $this->checklists->forPage($term, $queue->getCollection(), $date),
            'activities' => Activity::query()->where('teacher_id', $worker->id)->where('day_of_week', $today->format('l'))
                ->whereBetween('week_start', [$week->toDateString(), $week->addDays(6)->toDateString()])
                ->orderBy('start_time')->orderBy('id')->paginate(config('kidlink.dashboard.cdw_day_plan_page_size'), pageName: 'plan_page')
                ->withQueryString()->fragment('cdw-day-plan'),
            'assignment' => $this->assignments->forCdw($worker),
            'recommendations' => $this->recommendations->count($worker),
            'announcements' => $this->announcements->visibleTo($worker)->active()->latest()->orderByDesc('id')
                ->limit(config('kidlink.dashboard.cdw_announcements'))->get(),
        ];
    }
}
