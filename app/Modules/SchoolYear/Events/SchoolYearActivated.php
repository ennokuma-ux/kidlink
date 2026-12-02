<?php

namespace App\Modules\SchoolYear\Events;

use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class SchoolYearActivated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    // Carries the changed record to listeners after commit.
    public function __construct(public SchoolYear $year, public int $actorId) {}
}
