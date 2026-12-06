<?php

return [
    'interval_minutes' => max(1, (int) env('UPTIME_INTERVAL_MINUTES', 1)),
    'attempts' => min(2, max(1, (int) env('UPTIME_ATTEMPTS', 2))),
    'degraded_ms' => max(1, (int) env('UPTIME_DEGRADED_MS', 1000)),
];
