<?php

namespace App\Games\Events;

use App\Models\StudentGameAssignment;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class GameAssigned implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    // Carries the changed record to listeners after commit.
    public function __construct(public StudentGameAssignment $assignment) {}
}
