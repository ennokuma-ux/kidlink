<?php

namespace App\Modules\Notifications\Actions;

use App\Models\Announcement;
use App\Models\User;
use App\Modules\Notifications\Events\AnnouncementArchived;
use Illuminate\Support\Facades\DB;

class ArchiveAnnouncement
{
    // Archives the post once and signals cleanup after the update commits.
    public function execute(User $actor, Announcement $announcement): void
    {
        DB::transaction(
            // Serializes archiving with publication fan-out.
            function () use ($actor, $announcement): void {
                $post = Announcement::query()->lockForUpdate()->findOrFail($announcement->id);
                if (! $post->isArchived()) {
                    $post->forceFill([
                        'archived_at' => now(),
                        'archived_by' => $actor->id,
                        'is_pinned' => false,
                        'pinned_at' => null,
                    ])->save();

                    AnnouncementArchived::dispatch($post);
                }
            }
        );
    }
}
