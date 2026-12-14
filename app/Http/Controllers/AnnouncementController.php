<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementPollVote;
use App\Modules\Notifications\Actions\ArchiveAnnouncement;
use App\Modules\Notifications\Actions\PublishAnnouncement;
use App\Modules\Notifications\Http\Requests\AnnouncementSectionRequest;
use App\Modules\Notifications\Http\Requests\PublishAnnouncementRequest;
use App\Modules\Notifications\Services\AnnouncementAudiences;
use App\Modules\Notifications\Services\NotificationInbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AnnouncementController extends Controller
{
    // Lists visible announcements and clears their board indicators.
    public function index(Request $request, AnnouncementAudiences $audiences, NotificationInbox $inbox): View
    {
        $visible = $audiences->visibleTo($request->user())->active();
        $announcements = (clone $visible)->with(['author', 'comments.author', 'poll.options'])
            ->boardOrder()->paginate(config('kidlink.notifications.page_size'));
        $unreadAnnouncements = $inbox->readAnnouncements($request->user(), $visible, $announcements->modelKeys());
        $pollData = $this->pollData($announcements, $request->user()->id);

        $compose = in_array($request->user()->role, ['super_admin', 'teacher'], true);
        $selected = $compose ? $this->selectedAudienceSection($request, $audiences) : null;

        return view('announcements.index', compact('announcements', 'unreadAnnouncements', 'pollData', 'compose', 'selected'));
    }

    // Opens one visible post and clears only that post's indicator.
    public function show(Request $request, Announcement $announcement, NotificationInbox $inbox): View
    {
        Gate::authorize('view', $announcement);
        $inbox->readAnnouncements($request->user(), Announcement::query()->whereKey($announcement->id), []);
        if ($request->user()->role === 'student') {
            $items = [[
                'id' => null, 'picture' => \App\Modules\Notifications\Enums\NotificationType::AnnouncementPosted->childPicture(),
                'text' => $announcement->title, 'english' => $announcement->title,
            ]];

            return view('notifications.child', compact('items', 'announcement'));
        }
        $announcements = collect([$announcement->load(['author', 'comments.author', 'poll.options'])]);
        $pollData = $this->pollData($announcements, $request->user()->id);

        return view('announcements.index', compact('announcements', 'pollData') + ['single' => true, 'unreadAnnouncements' => []]);
    }

    // Lists archived posts that are visible to a staff member.
    public function archived(Request $request, AnnouncementAudiences $audiences): View
    {
        $announcements = $audiences->visibleTo($request->user())->archived()
            ->with(['author', 'archiver', 'comments.author', 'poll.options'])
            ->orderByDesc('archived_at')->orderByDesc('id')->paginate(config('kidlink.notifications.page_size'));
        $pollData = $this->pollData($announcements, $request->user()->id);

        return view('announcements.archived', compact('announcements', 'pollData'));
    }

    // Displays the post form and restores a previously selected section.
    public function create(Request $request, AnnouncementAudiences $audiences): View
    {
        $selected = $this->selectedAudienceSection($request, $audiences);

        return view('announcements.create', compact('selected'));
    }

    // Restores a failed form's section only when the author can post to it.
    private function selectedAudienceSection(Request $request, AnnouncementAudiences $audiences): ?\App\Modules\SchoolYear\Models\Section
    {
        return $audiences->sectionsFor($request->user())->find((int) $request->old('section_id'), ['id', 'name']);
    }

    // Returns a bounded, role-scoped section search for the post form.
    public function sections(AnnouncementSectionRequest $request, AnnouncementAudiences $audiences): JsonResponse
    {
        $term = mb_strtolower($request->validated('q') ?? '');
        $sections = $audiences->sectionsFor($request->user())->with('schoolYear:id,label')
            ->whereRaw('LOWER(name) LIKE ?', ['%'.$term.'%'])->orderBy('name')->orderBy('id')
            ->simplePaginate(config('kidlink.notifications.page_size'), ['id', 'name', 'school_year_id']);

        return response()->json([
            'items' => $sections->getCollection()->map(fn ($section) => ['id' => $section->id, 'name' => $section->name.' ('.$section->schoolYear->label.')']),
            'more' => $sections->hasMorePages(),
        ]);
    }

    // Publishes a validated announcement through the domain action.
    public function store(PublishAnnouncementRequest $request, PublishAnnouncement $publish): RedirectResponse
    {
        $publish->execute($request->user(), $request->validated());

        return to_route('announcements.index')->with('success', __('notifications.announcement_published'));
    }

    // Pins or unpins an active announcement within the worker's audience.
    public function pin(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('view', $announcement);

        $pinning = ! $announcement->is_pinned;

        $announcement->forceFill([
            'is_pinned' => $pinning,
            'pinned_at' => $pinning ? now() : null,
        ])->save();

        return redirect()->to(route('announcements.index').'#announcement-'.$announcement->id)
            ->with('success', $pinning ? __('Announcement pinned.') : __('Announcement unpinned.'));
    }

    // Archives a visible announcement and starts unread notification cleanup.
    public function archive(Request $request, Announcement $announcement, ArchiveAnnouncement $archive, AnnouncementAudiences $audiences): RedirectResponse
    {
        $visible = $audiences->visibleTo($request->user())->whereKey($announcement->id)->exists();
        abort_unless($visible, 404);
        $archive->execute($request->user(), $announcement);

        return to_route('announcements.index')->with('success', __('notifications.announcement_archived'));
    }

    /**
     * Everything the poll cards need, keyed by announcement id: the totals per
     * option, how many people voted, and what the current user picked. Done in
     * two grouped queries so a long board is not one query per poll.
     *
     * @return array<int, array{poll: AnnouncementPoll, closed: bool, counts: array<int,int>, voters: int, mine: array<int,int>}>
     */
    private function pollData($announcements, int $userId): array
    {
        $polls = $announcements->pluck('poll')->filter()->values();

        if ($polls->isEmpty()) {
            return [];
        }

        $pollIds = $polls->pluck('id')->all();

        $counts = AnnouncementPollVote::query()
            ->whereIn('announcement_poll_id', $pollIds)
            ->selectRaw('announcement_poll_option_id, COUNT(*) as total')
            ->groupBy('announcement_poll_option_id')
            ->pluck('total', 'announcement_poll_option_id');

        $voters = AnnouncementPollVote::query()
            ->whereIn('announcement_poll_id', $pollIds)
            ->selectRaw('announcement_poll_id, COUNT(DISTINCT user_id) as total')
            ->groupBy('announcement_poll_id')
            ->pluck('total', 'announcement_poll_id');

        $mine = AnnouncementPollVote::query()
            ->whereIn('announcement_poll_id', $pollIds)
            ->where('user_id', $userId)
            ->get(['announcement_poll_id', 'announcement_poll_option_id'])
            ->groupBy('announcement_poll_id');

        $data = [];

        foreach ($announcements as $announcement) {
            $poll = $announcement->poll;

            if (! $poll) {
                continue;
            }

            $poll->setRelation('announcement', $announcement);

            $data[$announcement->id] = [
                'poll' => $poll,
                'closed' => $poll->isClosed(),
                'counts' => $poll->options->mapWithKeys(fn ($option) => [$option->id => (int) ($counts[$option->id] ?? 0)])->all(),
                'voters' => (int) ($voters[$poll->id] ?? 0),
                'mine' => ($mine[$poll->id] ?? collect())->pluck('announcement_poll_option_id')->map(fn ($id) => (int) $id)->all(),
            ];
        }

        return $data;
    }

}
