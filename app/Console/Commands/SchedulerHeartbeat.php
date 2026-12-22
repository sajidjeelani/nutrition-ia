<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class SchedulerHeartbeat extends Command
{
    protected $signature = 'seve:scheduler-heartbeat';

    protected $description = 'Write a privacy-safe scheduler timestamp to the configured cache';

    public function handle(): int
    {
        if (! config('runtime.scheduler_enabled')) {
            return self::FAILURE;
        }
        Cache::put('operations:scheduler:last_seen', now()->timestamp, 300);
        $this->line('Scheduler heartbeat recorded.');

        return self::SUCCESS;
    }
}
