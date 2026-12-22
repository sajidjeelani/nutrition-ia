<?php

return [
    // Explicitly reviewed topology; defaults preserve existing single-node development.
    'multi_instance' => (bool) env('MULTI_INSTANCE', false),
    'scheduler_enabled' => (bool) env('SCHEDULER_ENABLED', false),
    'queue_enabled' => (bool) env('RUNTIME_QUEUE_ENABLED', false),
    'worker_timeout' => (int) env('QUEUE_WORKER_TIMEOUT', 60),
];
