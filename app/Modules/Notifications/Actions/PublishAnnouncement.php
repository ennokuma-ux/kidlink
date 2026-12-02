<?php

namespace App\Modules\Notifications\Actions;

use App\Models\Announcement;
use App\Models\User;
use App\Modules\Notifications\Enums\AnnouncementAudience;
use App\Modules\Notifications\Events\AnnouncementPublished;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PublishAnnouncement
{
    // Publishes one announcement and its poll before notifying the audience.
    public function execute(User $author, array $data): Announcement
    {
        $audience = AnnouncementAudience::from($data['audience'] ?? AnnouncementAudience::Everyone->value);
        $section = $audience === AnnouncementAudience::Section ? (int) $data['section_id'] : null;
        Gate::forUser($author)->authorize('publish', [Announcement::class, $audience, $section]);

        return DB::transaction(
            // Saves the post, optional poll and event together.
            function () use ($author, $data, $audience, $section): Announcement {
                $pinned = (bool) ($data['is_pinned'] ?? false);
                $post = Announcement::create([
                    'author_id' => $author->id,
                    'title' => trim($data['title']),
                    'body' => trim($data['body']),
                    'tag' => ($data['tag'] ?? null) ?: null,
                    'is_pinned' => $pinned,
                    'pinned_at' => $pinned ? now() : null,
                    'audience' => $audience,
                    'section_id' => $section,
                ]);

                if ($data['poll_enabled'] ?? false) {
                    $this->poll($post, $data);
                }

                AnnouncementPublished::dispatch($post);

                return $post;
            }
        );
    }

    // Creates the optional poll with its original option order.
    private function poll(Announcement $post, array $data): void
    {
        $poll = $post->poll()->create([
            'question' => trim($data['poll_question']),
            'allow_multiple' => (bool) ($data['poll_multiple'] ?? false),
            'closes_at' => $data['poll_closes_at'] ?? null,
        ]);

        foreach (array_values($data['poll_options']) as $position => $label) {
            $poll->options()->create(['label' => trim($label), 'position' => $position]);
        }
    }
}
