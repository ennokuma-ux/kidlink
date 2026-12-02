<?php

namespace App\Modules\Notifications\Listeners;

use App\Games\GameCatalog;
use App\Models\AccountRequest;
use App\Models\Announcement;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Events\AttendanceSubmitted;
use App\Modules\Attendance\Events\CorrectionRequested;
use App\Modules\Attendance\Events\CorrectionReviewed;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Eccd\Events\EccdEvaluationFinalized;
use App\Modules\Expert\Events\ExpertRecommendationCreated;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Notifications\Enums\NotificationType as Type;
use App\Modules\Notifications\Events\AnnouncementArchived;
use App\Modules\Notifications\Events\AnnouncementPublished;
use App\Games\Events\GameAssigned;
use App\Modules\Notifications\Services\AnnouncementAudiences;
use App\Modules\Notifications\Services\NotificationDelivery;
use App\Modules\Profiling\Enums\AccountsTab;
use App\Modules\Profiling\Events\AccountIntakeReviewed;
use App\Modules\Profiling\ParentChildLinks;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Events\SchoolYearActivated;
use App\Modules\SchoolYear\Events\SchoolYearClosed;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

class SendNotifications
{
    // Receives the shared delivery, audience and guardian-link lookups.
    public function __construct(
        private NotificationDelivery $delivery,
        private AnnouncementAudiences $audiences,
        private ParentChildLinks $links,
        private CenterSettings $settings,
    ) {}

    // Subscribes to events raised after the originating transaction commits.
    public function subscribe(): array
    {
        return [
            AnnouncementPublished::class => 'announcement',
            AnnouncementArchived::class => 'archive',
            AttendanceSubmitted::class => 'attendance',
            CorrectionRequested::class => 'correctionRequested',
            CorrectionReviewed::class => 'correctionReviewed',
            EccdEvaluationFinalized::class => 'evaluation',
            ExpertRecommendationCreated::class => 'recommendation',
            AccountIntakeReviewed::class => 'accountReviewed',
            SchoolYearActivated::class => 'yearActivated',
            SchoolYearClosed::class => 'yearClosed',
            GameAssigned::class => 'game',
        ];
    }

    // Sends a published announcement while serializing delivery with archiving.
    public function announcement(AnnouncementPublished $event): void
    {
        DB::transaction(
            // Prevents a concurrent archive from leaving stale unread entries.
            function () use ($event): void {
                $post = Announcement::query()->lockForUpdate()->find($event->announcement->id);
                if ($post === null || $post->isArchived()) {
                    return;
                }

                $notice = Type::AnnouncementPosted->notice(['title' => $post->title], 'announcements.show',
                    ['announcement' => $post->id], $post->tag === null ? 'megaphone' : 'flag',
                    Announcement::class, $post->id, (string) $post->id);
                $this->delivery->send($notice, $this->audiences->recipients($post), $post->author_id);
            }
        );
    }

    // Removes only unread entries about the archived post.
    public function archive(AnnouncementArchived $event): void
    {
        DB::table('notifications')->where('type', Type::AnnouncementPosted->notificationClass())
            ->where('subject_type', Announcement::class)->where('subject_id', (string) $event->announcement->id)
            ->whereNull('read_at')->delete();
    }

    // Applies the center switch to both absence and late alerts.
    public function attendance(AttendanceSubmitted $event): void
    {
        if ($this->settings->values()['notify_guardians_attendance']) {
            $this->attendanceMarks($event, AttendanceStatus::Absent, Type::ChildAbsent);
            $this->attendanceMarks($event, AttendanceStatus::Late, Type::ChildLate);
        }
    }

    // Resolves linked guardians in SQL and sends at most one notice per child and date.
    private function attendanceMarks(AttendanceSubmitted $event, AttendanceStatus $mark, Type $type): void
    {
        $sheet = $event->sheet;
        $day = $sheet->date->toDateString();
        $links = Student::forGuardianLogin(DB::raw('users.id'))->whereColumn('students.id', 'attendance.student_id')
            ->where('students.is_active', true)->selectRaw('1');
        $recipients = $this->delivery->eligible(User::query()->where('users.role', 'parent'), $type, $sheet->submitted_by)
            ->crossJoin('attendance')->join('students', 'students.id', '=', 'attendance.student_id')->whereExists($links)
            ->where('attendance.attendance_sheet_id', $sheet->id)->where('attendance.status', $mark->value)
            ->orderBy('attendance.id')->orderBy('users.id')
            ->select('users.id as recipient_id', 'attendance.student_id', 'students.first_name');

        $size = $this->delivery->chunkSize();
        foreach ($recipients->toBase()->lazy($size)->chunk($size) as $chunk) {
            $rows = [];
            foreach ($chunk as $recipient) {
                $notice = $type->notice(['child' => $recipient->first_name, 'date' => $day], 'parent.attendance.index',
                    ['child_id' => $recipient->student_id, 'month' => substr($day, 0, 7)], $mark->icon(),
                    Student::class, $recipient->student_id, $recipient->student_id.':'.$day);
                $rows[] = $this->delivery->row($notice, $recipient->recipient_id);
            }
            $this->delivery->insert($rows);
        }
    }

    // Alerts active Super Admins when a CDW files a correction.
    public function correctionRequested(CorrectionRequested $event): void
    {
        $correction = $event->correction;
        $notice = Type::CorrectionRequested->notice([], 'admin.attendance.corrections.index',
            [], 'clipboard', AttendanceCorrection::class, $correction->id, (string) $correction->id);
        $this->delivery->send($notice, User::query()->where('role', 'super_admin'), $correction->requested_by);
    }

    // Alerts the CDW who requested a correction when a decision is recorded.
    public function correctionReviewed(CorrectionReviewed $event): void
    {
        $correction = $event->correction;
        $notice = Type::CorrectionReviewed->notice(['decision' => ['key' => 'notifications.decisions.'.$correction->status->value]],
            'teacher.attendance.corrections.show', ['attendance' => $correction->attendance_id],
            'clipboard', AttendanceCorrection::class, $correction->id, (string) $correction->id);
        $this->delivery->send($notice, User::query()->where('role', 'teacher')->whereKey($correction->requested_by), $event->actorId);
    }

    // Sends published plain-language assessment results to current guardian accounts.
    public function evaluation(EccdEvaluationFinalized $event): void
    {
        $evaluation = $event->evaluation;
        $child = $evaluation->student;
        if (! $child?->is_active) {
            return;
        }

        $notice = Type::EccdFinalized->notice(['child' => $child->first_name], 'parent.milestones.index',
            ['child_id' => $child->id, 'evaluation_id' => $evaluation->id], 'clipboard',
            Student::class, $child->id, $evaluation->id.':'.$evaluation->revision);
        $this->delivery->send($notice, $this->links->parentsFor($child), $evaluation->finalized_by);
    }

    // Notifies the section's CDW and the Super Admins for configured official rules.
    public function recommendation(ExpertRecommendationCreated $event): void
    {
        $recommendation = $event->recommendation;
        $code = $recommendation->rule_snapshot['code'] ?? '';
        $notice = Type::RecommendationCreated->notice(['rule' => $code], 'teacher.recommendations.index', [],
            'lightbulb', ExpertRecommendation::class, $recommendation->id, (string) $recommendation->id);
        $this->delivery->send($notice, User::query()->activeChildDevelopmentWorkers()->whereKey($recommendation->section?->teacher_id), $event->actorId);

        if (in_array($code, config('kidlink.notifications.official_rules'), true)) {
            $notice = Type::RecommendationCreated->notice(['rule' => $code], 'admin.recommendations.index', [],
                'lightbulb', ExpertRecommendation::class, $recommendation->id, (string) $recommendation->id);
            $this->delivery->send($notice, User::query()->where('role', 'super_admin'), $event->actorId);
        }
    }

    // Notifies the intake requester with the recorded decision.
    public function accountReviewed(AccountIntakeReviewed $event): void
    {
        $request = $event->request;
        $notice = Type::AccountRequestReviewed->notice(['decision' => ['key' => 'notifications.decisions.'.$request->status]],
            'teacher.accounts.index', ['view' => AccountsTab::Requests->value], 'people',
            AccountRequest::class, $request->id, (string) $request->id);
        $this->delivery->send($notice, User::query()->where('role', 'teacher')->whereKey($request->requested_by), $event->actorId);
    }

    // Announces activation to active staff other than the actor.
    public function yearActivated(SchoolYearActivated $event): void
    {
        $this->schoolYear(Type::SchoolYearActivated, $event->year, $event->actorId);
    }

    // Announces closure to active staff other than the actor.
    public function yearClosed(SchoolYearClosed $event): void
    {
        $this->schoolYear(Type::SchoolYearClosed, $event->year, $event->actorId);
    }

    // Uses each staff role's existing school year, dashboard or announcement page.
    private function schoolYear(Type $type, SchoolYear $year, int $actor): void
    {
        $destinations = [
            'super_admin' => ['admin.school-years.show', ['schoolYear' => $year->id]],
            'teacher' => ['teacher.dashboard', []],
            'admin' => ['announcements.index', []],
        ];

        foreach ($destinations as $role => [$route, $parameters]) {
            $notice = $type->notice(['year' => $year->label], $route, $parameters, 'calendar',
                SchoolYear::class, $year->id, (string) $year->id);
            $this->delivery->send($notice, User::query()->where('role', $role), $actor);
        }
    }

    // Sends a new assignment to the child or the children who gain access through class.
    public function game(GameAssigned $event): void
    {
        $assignment = $event->assignment;
        $game = GameCatalog::game($assignment->game_slug);
        if ($game === null || ! StudentGameAssignment::query()->whereKey($assignment->id)->exists()) {
            return;
        }

        $children = Student::query()->where('students.is_active', true)->whereColumn('students.user_id', 'users.id');
        if ($assignment->student_id !== null) {
            $children->whereKey($assignment->student_id);
        } else {
            $children->where('teacher_id', $assignment->teacher_id)->where('class_name', $assignment->class_name)
                ->whereNotExists(StudentGameAssignment::query()->whereColumn('student_id', 'students.id')
                    ->where('game_slug', $assignment->game_slug)->selectRaw('1'));
        }

        $notice = Type::GameAssigned->notice(['game' => ['key' => 'tutorial_stage.games.'.$game['slug'].'.name']],
            'student.game.show', ['type' => $game['slug']], $game['icon'], StudentGameAssignment::class, $game['slug'], (string) $assignment->id);
        $this->delivery->send($notice, User::query()->where('role', 'student')->whereExists($children->selectRaw('1')), $assignment->assigned_by);
    }
}
