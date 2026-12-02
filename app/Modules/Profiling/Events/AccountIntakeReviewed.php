<?php

namespace App\Modules\Profiling\Events;

use App\Models\AccountRequest;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class AccountIntakeReviewed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    // Carries the changed record to listeners after commit.
    public function __construct(public AccountRequest $request, public int $actorId) {}
}
