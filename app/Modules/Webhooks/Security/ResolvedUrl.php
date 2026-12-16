<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Security;

final readonly class ResolvedUrl
{
    public function __construct(
        public string $host,
        public int $port,
        /** The checked address the request must connect to (pinned, so DNS cannot change it in between). */
        public string $ip,
        public bool $hostIsIp,
    ) {}

    /** cURL's CURLOPT_RESOLVE entry ("host:port:address"; IPv6 in brackets). */
    public function curlResolve(): string
    {
        $address = str_contains($this->ip, ':') ? '['.$this->ip.']' : $this->ip;

        return "{$this->host}:{$this->port}:{$address}";
    }
}
