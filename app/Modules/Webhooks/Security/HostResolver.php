<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Security;

interface HostResolver
{
    /** @return list<string> every IPv4 and IPv6 address the host name resolves to */
    public function resolve(string $host): array;
}
