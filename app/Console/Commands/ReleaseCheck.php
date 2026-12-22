<?php

namespace App\Console\Commands;

final class ReleaseCheck extends ReadinessCheck
{
    protected $signature = 'seve:release-check {--local : Local dependency and migration checks} {--production-readiness : Strict production gate}';

    protected $description = 'Non-destructive release preflight; no migrations, deployment or credential output';
}
