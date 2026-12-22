<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

if (config('runtime.scheduler_enabled')) {
    Schedule::command('seve:scheduler-heartbeat')->everyMinute()->onOneServer()->withoutOverlapping(2);
}
// Retention prune commands remain READY BUT NOT ENABLED pending policy approval.

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
