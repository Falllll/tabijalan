<?php

declare(strict_types=1);

return [
    // LOCAL ONLY. true allows http:// and private/loopback hosts (e.g. HookScope on localhost).
    // Keep false anywhere reachable from the internet: it disables the SSRF guard.
    'allow_private_hosts' => (bool) env('WEBHOOKS_ALLOW_PRIVATE_HOSTS', false),

    // Seconds to wait after failed attempt 1, 2, ... ; after the last one the endpoint is disabled.
    'retry_after_seconds' => [60, 300, 1800, 7200, 43200],

    'max_endpoints_per_agency' => 10,

    'connect_timeout_seconds' => 3,
    'timeout_seconds' => 10,
];
