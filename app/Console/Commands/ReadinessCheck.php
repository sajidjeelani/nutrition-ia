<?php

namespace App\Console\Commands;

use App\Services\Security\RuntimeReadiness;
use Illuminate\Console\Command;

class ReadinessCheck extends Command
{
    protected $signature = 'seve:readiness-check {--local : Local dependency checks only} {--production-readiness : Strict production gate}';

    protected $description = 'Private bounded runtime diagnostics; never prints dependency details or secrets';

    public function handle(RuntimeReadiness $readiness): int
    {
        if ((bool) $this->option('local') === (bool) $this->option('production-readiness')) {
            $this->error('Choose exactly one mode: --local or --production-readiness.');

            return self::INVALID;
        }
        $production = (bool) $this->option('production-readiness');
        $checks = $readiness->checks($production, $this instanceof ReleaseCheck);
        foreach ($checks as $name => $pass) {
            $this->line($name.': '.($pass ? 'PASS' : 'FAIL'));
        }
        if (! $production) {
            $this->line('Local mode does not certify production readiness.');
        }

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
