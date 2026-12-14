<?php

namespace App\Modules\Notifications\Services;

use App\Models\Announcement;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Models\User;
use App\Modules\Expert\Models\InterventionShare;
use App\Modules\Notifications\Enums\NotificationType as Type;
use App\Support\GameAssignmentAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\App;

class NotificationInbox
{
    // Shares current announcement visibility with Child Mode and the board.
    public function __construct(private AnnouncementAudiences $audiences) {}

    // Provides a stable latest-first inbox for one signed-in user.
    public function query(User $user): Builder
    {
        $query = $user->notifications()->getQuery()->reorder()->orderByDesc('created_at')->orderByDesc('id');

        if ($user->role === 'student') {
            $posts = $this->audiences->visibleTo($user)->active();
            $child = Student::where('user_id', $user->id)->where('is_active', true)->orderBy('id')->first();
            $games = $child === null ? [] : GameAssignmentAccess::slugsFor($child);

            $query->where(
                // Keeps currently visible announcements and assigned games as the only child inbox entries.
                fn (Builder $items) => $items
                    ->where(fn (Builder $postsQuery) => $postsQuery->where('type', Type::AnnouncementPosted->notificationClass())
                        ->where('subject_type', Announcement::class)->whereIn('subject_id', $posts->selectRaw('CAST(announcements.id AS TEXT)')))
                    ->orWhere(fn (Builder $gamesQuery) => $gamesQuery->where('type', Type::GameAssigned->notificationClass())
                        ->where('subject_type', StudentGameAssignment::class)->whereIn('subject_id', $games))
            );
        }

        if ($user->role === 'parent') {
            $children = Student::forGuardianLogin($user->id)->where('students.is_active', true);
            $query->where(
                // Hides a family message from the inbox once the guardian loses access to its child.
                fn (Builder $items) => $items->where('type', '!=', Type::InterventionShared->notificationClass())
                    ->orWhere(
                        // Keeps only shared messages for currently linked children.
                        fn (Builder $shared) => $shared->where('subject_type', InterventionShare::class)
                            ->whereIn('subject_id', $children->selectRaw('CAST(students.id AS TEXT)'))));
        }

        return $query;
    }

    // Returns the count and localized items displayed in the header and polling endpoint.
    public function summary(User $user): array
    {
        $query = $this->query($user);

        return [
            'unread' => (clone $query)->whereNull('read_at')->count(),
            'items' => $query->limit(config('kidlink.notifications.panel_size'))->get()->map($this->present(...))->all(),
        ];
    }

    // Paginates the inbox with an optional unread filter.
    public function page(User $user, bool $unread): LengthAwarePaginator
    {
        return $this->query($user)->when($unread, fn (Builder $items) => $items->whereNull('read_at'))
            ->paginate(config('kidlink.notifications.page_size'))->withQueryString()->through($this->present(...));
    }

    // Localizes message parameters and returns only fields safe for the current viewer.
    public function present(DatabaseNotification $item): array
    {
        return [
            'id' => $item->id,
            'type' => $item->data['type'] ?? null,
            'text' => $this->message($item, App::getLocale()),
            'icon' => $item->data['icon'] ?? 'file-tray-stacked',
            'time' => $item->created_at->locale(App::getLocale())->diffForHumans(),
            'unread' => $item->read_at === null,
        ];
    }

    // Renders the stored translation key in the requested language.
    public function message(DatabaseNotification $item, string $locale): string
    {
        $parameters = array_map(
            // Translates named values such as a game title or an approval status.
            fn (mixed $value) => is_array($value) ? __($value['key'], [], $locale) : $value,
            $item->data['parameters'] ?? []
        );

        if (($item->data['type'] ?? null) === Type::InterventionShared->value) {
            $key = filled($parameters['area'] ?? null) ? 'interventions.message_area' : 'interventions.message';
            $note = $parameters['note'] ?? null;
            unset($parameters['note']);

            return __($key, array_filter($parameters), $locale).($note === null ? '' : ' '.$note);
        }

        return __($item->data['message_key'] ?? 'notifications.title', $parameters, $locale);
    }

    // Clears currently visible announcement notices, returning new badges for the rows on this page.
    public function readAnnouncements(User $user, Builder $visible, array $pageIds): array
    {
        $unread = $this->unreadAnnouncements($user, $visible);
        $new = $pageIds === [] ? [] : (clone $unread)->whereIn('subject_id', array_map('strval', $pageIds))->pluck('subject_id')->all();
        $unread->update(['read_at' => now()]);

        return $new;
    }

    // Counts the owner's unread notices for announcements still visible on the board.
    public function unreadAnnouncementCount(User $user): int
    {
        return $this->unreadAnnouncements($user, $this->audiences->visibleTo($user)->active())->count();
    }

    // Matches unread announcement notifications to posts within the supplied scope.
    private function unreadAnnouncements(User $user, Builder $visible): MorphMany
    {
        return $user->unreadNotifications()->where('type', Type::AnnouncementPosted->notificationClass())
            ->where('subject_type', Announcement::class)->whereIn('subject_id', $visible->selectRaw('CAST(announcements.id AS TEXT)'));
    }

    // Returns the child badge count and unread game ribbons in the existing stats payload.
    public function childIndicators(User $user): array
    {
        $unread = $this->query($user)->whereNull('read_at');

        return [
            'unread' => (clone $unread)->count(),
            'new_games' => $unread->where('type', Type::GameAssigned->notificationClass())
                ->reorder()->distinct()->pluck('subject_id')->all(),
        ];
    }

    // Marks the owner's currently visible inbox entries as read.
    public function markAll(User $user): void
    {
        $this->query($user)->reorder()->whereNull('read_at')->update(['read_at' => now()]);
    }

    // Clears the ribbon when the child opens an authorized game.
    public function readGame(User $user, string $slug): void
    {
        $user->unreadNotifications()->where('type', Type::GameAssigned->notificationClass())
            ->where('subject_type', StudentGameAssignment::class)->where('subject_id', $slug)->update(['read_at' => now()]);
    }
}
