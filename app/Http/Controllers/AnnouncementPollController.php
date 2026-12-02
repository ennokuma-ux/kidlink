<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AnnouncementPollVote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AnnouncementPollController extends Controller
{
    // Lets a member of the audience vote or replace their existing vote.
    public function vote(Request $request, Announcement $announcement)
    {
        Gate::authorize('view', $announcement);

        $poll = $announcement->poll;
        abort_if($poll === null, 404);
        $poll->setRelation('announcement', $announcement);

        $back = redirect()->to(route('announcements.index').'#announcement-'.$announcement->id)
            ->with('open_announcement', $announcement->id);

        if ($poll->isClosed()) {
            return $back->with('error', __('This poll has closed.'));
        }

        $picked = collect((array) $request->input('options', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($picked->isEmpty()) {
            return $back->with('error', __('Choose an option before voting.'));
        }

        if (! $poll->allow_multiple && $picked->count() > 1) {
            return $back->with('error', __('You can only choose one option in this poll.'));
        }

        $valid = $poll->options()->whereIn('id', $picked->all())->pluck('id');

        if ($valid->count() !== $picked->count()) {
            return $back->with('error', __('That option is not part of this poll.'));
        }

        $userId = $request->user()->id;

        // Replaces the previous selections in one transaction.
        DB::transaction(function () use ($poll, $valid, $userId) {
            AnnouncementPollVote::where('announcement_poll_id', $poll->id)
                ->where('user_id', $userId)
                ->delete();

            foreach ($valid as $optionId) {
                AnnouncementPollVote::create([
                    'announcement_poll_id' => $poll->id,
                    'announcement_poll_option_id' => $optionId,
                    'user_id' => $userId,
                ]);
            }
        });

        return $back->with('success', __('Your vote has been recorded.'));
    }
}
