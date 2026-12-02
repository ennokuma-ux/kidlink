<?php

namespace App\Modules\Notifications\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneNotifications extends Command
{
    protected $signature = 'kidlink:prune-notifications';

    protected $description = 'Remove read notifications past the configured retention period';

    // Deletes notifications whose read timestamp falls beyond the retention period.
    public function handle(): int
    {
        DB::table('notifications')->where('read_at', '<', now()->subDays(config('kidlink.notifications.retention_days')))->delete();

        return self::SUCCESS;
    }
}
