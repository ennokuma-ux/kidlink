<?php

namespace App\Modules\Eccd\Console;

use App\Modules\Eccd\Services\EccdReferenceImporter;
use Illuminate\Console\Command;

class SyncEccdReference extends Command
{
    protected $signature = 'kidlink:eccd-sync';

    // Sets the command's localized description without loading or modifying any reference rows.
    public function __construct()
    {
        parent::__construct();
        $this->setDescription(__('eccd_checklist.reference_description'));
    }

    // Synchronizes the deployment's reference files without changing assessment marks.
    public function handle(EccdReferenceImporter $importer): int
    {
        $importer->sync();
        $this->info(__('eccd_checklist.reference_synced'));

        return self::SUCCESS;
    }
}
