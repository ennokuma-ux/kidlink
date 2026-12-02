<?php

namespace App\Modules\Expert\Console;

use App\Modules\Expert\Actions\RunExpertSystem;
use App\Modules\Expert\Enums\Trigger;
use Illuminate\Console\Command;

final class RunExpertRules extends Command
{
    protected $signature = 'kidlink:expert-run';

    protected $description = 'Run expert rules for children enrolled in the active school year';

    // Runs the nightly cohort and prints its size.
    public function handle(RunExpertSystem $run): int
    {
        $this->info(__('expert.run_finished', ['count' => $run->execute(Trigger::Nightly)]));

        return self::SUCCESS;
    }
}
