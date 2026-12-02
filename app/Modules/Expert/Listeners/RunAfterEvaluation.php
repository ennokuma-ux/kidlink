<?php

namespace App\Modules\Expert\Listeners;

use App\Modules\Eccd\Events\EccdEvaluationFinalized;
use App\Modules\Expert\Actions\RunExpertSystem;
use App\Modules\Expert\Enums\Trigger;

final class RunAfterEvaluation
{
    // Runs inference for the child whose ECCD results were finalized.
    public function handle(EccdEvaluationFinalized $event): void
    {
        app(RunExpertSystem::class)->execute(Trigger::EvaluationFinalized, [$event->evaluation->student_id], $event->evaluation->school_year_id);
    }
}
