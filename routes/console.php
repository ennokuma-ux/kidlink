<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('kidlink:expert-run')->dailyAt(config('kidlink.expert.nightly_at'))->withoutOverlapping();
Schedule::command('kidlink:notify-eccd-due')->dailyAt(config('kidlink.notifications.eccd_due_at'))->withoutOverlapping();
Schedule::command('kidlink:prune-notifications')->weekly()->withoutOverlapping();
