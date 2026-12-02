<?php

namespace App\Modules\Notifications\Services;

use App\Models\Announcement;
use App\Models\Student;
use App\Models\User;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Notifications\Enums\AnnouncementAudience as Audience;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AnnouncementAudiences
{
    // Lists sections available to the person publishing an announcement.
    public function sectionsFor(User $author): Builder
    {
        return Section::query()->when($author->role === 'teacher', fn (Builder $sections) => $sections->where('teacher_id', $author->id));
    }

    // Applies the user's audience to the board, archive and single-post queries.
    public function visibleTo(User $user): Builder
    {
        if (! $user->is_active) {
            return Announcement::query()->whereRaw('1 = 0');
        }

        if (in_array($user->role, config('kidlink.notifications.moderator_roles'), true)) {
            return Announcement::query();
        }

        $staff = in_array($user->role, config('kidlink.notifications.staff_roles'), true);
        $memberships = $this->memberships($user);

        return Announcement::query()->where(
            // Keeps authors' posts visible alongside the user's audiences.
            function (Builder $posts) use ($user, $staff, $memberships): void {
                $posts->where('audience', Audience::Everyone);
                if ($staff) {
                    $posts->orWhere('audience', Audience::Staff)->orWhere('author_id', $user->id);
                }
                if (in_array($user->role, ['parent', 'student'], true)) {
                    $posts->orWhere('audience', Audience::Families);
                }
                $posts->orWhere(fn (Builder $posts) => $posts->where('audience', Audience::Section)->whereIn('section_id', $memberships));
            }
        );
    }

    // Finds the user's sections through staff assignment or continuing child enrollment.
    private function memberships(User $user): Builder
    {
        if ($user->role === 'teacher') {
            return Section::query()->where('teacher_id', $user->id)->select('id');
        }

        $children = Student::query()->where('students.is_active', true);
        match ($user->role) {
            'parent' => $children->forGuardianLogin($user->id),
            'student' => $children->where('students.user_id', $user->id),
            default => $children->whereRaw('1 = 0'),
        };

        return Section::query()->whereHas('enrollments', fn (Builder $placements) => $placements
            ->where('status', EnrollmentStatus::Continuing)->whereIn('student_id', $children->select('students.id')))->select('id');
    }

    // Builds a recipient query using the same roles, enrollments and guardian rules as the board.
    public function recipients(Announcement $post): Builder
    {
        return match ($post->audience) {
            Audience::Everyone => User::query()->whereIn('role', [...config('kidlink.ui.announcement_roles'), 'student']),
            Audience::Staff => User::query()->whereIn('role', config('kidlink.notifications.staff_roles')),
            Audience::Families => User::query()->whereIn('role', ['parent', 'student']),
            Audience::Section => $this->sectionRecipients($post->section_id),
        };
    }

    // Selects the section CDW, active child logins and currently linked guardian logins in SQL.
    private function sectionRecipients(int $sectionId): Builder
    {
        $children = Student::query()->where('students.is_active', true)->whereHas('enrollments', fn (Builder $placements) => $placements
            ->where('section_id', $sectionId)->where('status', EnrollmentStatus::Continuing));

        return User::query()->where(
            // Groups recipient alternatives before the delivery eligibility filters.
            fn (Builder $users) => $users
                ->where(fn (Builder $cdw) => $cdw->where('role', 'teacher')->whereExists(Section::query()
                    ->whereKey($sectionId)->whereColumn('sections.teacher_id', 'users.id')->selectRaw('1')))
                ->orWhere(fn (Builder $students) => $students->where('role', 'student')->whereExists((clone $children)
                    ->whereColumn('students.user_id', 'users.id')->selectRaw('1')))
                ->orWhere(fn (Builder $parents) => $parents->where('role', 'parent')->whereExists((clone $children)
                    ->forGuardianLogin(DB::raw('users.id'))->selectRaw('1')))
        );
    }
}
