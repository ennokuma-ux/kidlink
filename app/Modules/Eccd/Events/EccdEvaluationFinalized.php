<?php

namespace App\Modules\Eccd\Events;

use App\Modules\Eccd\Models\EccdEvaluation;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class EccdEvaluationFinalized implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    // Carries the published evaluation to subscribers after commit.
    public function __construct(public EccdEvaluation $evaluation) {}
}
