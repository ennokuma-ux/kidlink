<?php

namespace App\Modules\Expert\Events;

use App\Modules\Expert\Models\ExpertRecommendation;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class ExpertRecommendationCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    // Carries a new recommendation after the transaction commits.
    public function __construct(public ExpertRecommendation $recommendation, public ?int $actorId = null) {}
}
