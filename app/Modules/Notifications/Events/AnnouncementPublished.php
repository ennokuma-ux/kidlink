<?php

namespace App\Modules\Notifications\Events;

use App\Models\Announcement;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class AnnouncementPublished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    // Carries the changed record to listeners after commit.
    public function __construct(public Announcement $announcement) {}
}
