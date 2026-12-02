<?php

namespace App\Modules\Notifications\Policies;

use App\Models\Announcement;
use App\Models\User;
use App\Modules\Notifications\Enums\AnnouncementAudience;
use App\Modules\Notifications\Services\AnnouncementAudiences;
use Illuminate\Auth\Access\Response;

class AnnouncementPolicy
{
    // Reuses the board's visibility and section membership rules.
    public function __construct(private AnnouncementAudiences $audiences) {}

    // Hides posts outside the viewer's audience or the active board.
    public function view(User $user, Announcement $post): Response
    {
        return $this->audiences->visibleTo($user)->active()->whereKey($post->id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    // Identifies staff who can publish announcements.
    public function create(User $user): bool
    {
        return $user->is_active && in_array($user->role, config('kidlink.notifications.staff_roles'), true);
    }

    // Allows a CDW to address families, everyone, or one of their own sections.
    public function publish(User $user, AnnouncementAudience $audience, ?int $sectionId): bool
    {
        if (! $this->create($user) || ($user->role === 'teacher' && $audience === AnnouncementAudience::Staff)) {
            return false;
        }

        return $audience !== AnnouncementAudience::Section || $this->audiences->sectionsFor($user)->whereKey($sectionId)->exists();
    }
}
