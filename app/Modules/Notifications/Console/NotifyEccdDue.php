<?php

namespace App\Modules\Notifications\Console;

use App\Modules\Notifications\Actions\SendEccdReminders;
use Illuminate\Console\Command;

class NotifyEccdDue extends Command
{
    protected $signature = 'kidlink:notify-eccd-due';

    protected $description = 'Send ECCD due and overdue notifications to assigned Child Development Workers';

    // Sends any reminders that have not been delivered for their assessment window.
    public function handle(SendEccdReminders $reminders): int
    {
        $reminders->execute();

        return self::SUCCESS;
    }
}
