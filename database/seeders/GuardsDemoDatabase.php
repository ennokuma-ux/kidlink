<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;

trait GuardsDemoDatabase
{
    // Allows demo data only in a local or testing environment using SQLite.
    private function maySeedDemoData(): bool
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn(__('hardening.demo_environment'));

            return false;
        }

        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->command?->warn(__('hardening.demo_driver'));

            return false;
        }

        return true;
    }
}
