<?php

namespace App\Modules\Expert\Console;

use App\Modules\Expert\Services\ExpertRuleImporter;
use App\Modules\Expert\Services\RuleBaseDocument;
use Illuminate\Console\Command;

final class WriteExpertRulesDoc extends Command
{
    protected $signature = 'kidlink:expert-rules-doc';

    protected $description = 'Generate the Appendix L rule base from the versioned JSON';

    // Writes the generated document from the same definitions used by the importer.
    public function handle(ExpertRuleImporter $importer, RuleBaseDocument $document): int
    {
        $written = file_put_contents(base_path('docs/expert-system/rule-base.md'), $document->render($importer->read()));

        return $written === false ? self::FAILURE : self::SUCCESS;
    }
}
