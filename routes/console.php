<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('kidlink:expert-run')->dailyAt(config('kidlink.expert.nightly_at'))->withoutOverlapping();
