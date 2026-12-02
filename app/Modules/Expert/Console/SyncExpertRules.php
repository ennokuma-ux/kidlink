<?php

namespace App\Modules\Expert\Console;

use App\Modules\Expert\Services\ExpertRuleImporter;
use Illuminate\Console\Command;

final class SyncExpertRules extends Command
{
    protected $signature = 'kidlink:expert-sync';

    protected $description = 'Validate and import the versioned expert rule base';

    // Validates all rule definitions and reports the number synchronized.
    public function handle(ExpertRuleImporter $importer): int
    {
        $this->info(__('expert.sync_finished', ['count' => $importer->sync()]));

        return self::SUCCESS;
    }
}
