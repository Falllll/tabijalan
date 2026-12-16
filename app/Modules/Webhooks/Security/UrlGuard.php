<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Security;

/**
 * SSRF guard for agency webhook URLs, run on registration AND before every send:
 *  - https only (http only when WEBHOOKS_ALLOW_PRIVATE_HOSTS=true, a local-only switch);
 *  - no credentials in the URL;
 *  - the host must resolve, and EVERY address must be public: private, reserved, loopback,
 *    link-local, CGNAT, multicast, documentation, IPv4-mapped and NAT64 ranges are refused;
 *  - the sender then connects to the checked address only (CURLOPT_RESOLVE pin), with redirects off.
 */
final readonly class UrlGuard
{
    /** @var list<string> */
    private const array BLOCKED_CIDRS = [
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
        '192.0.0.0/24', '192.0.2.0/24', '192.88.99.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24',
        '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4', '255.255.255.255/32',
        '::/128', '::1/128', '::ffff:0:0/96', '64:ff9b::/96', '64:ff9b:1::/48', '100::/64', '2001::/23',
        '2001:db8::/32', '2002::/16', 'fc00::/7', 'fe80::/10', 'fec0::/10', 'ff00::/8',
    ];

    public function __construct(
        private HostResolver $resolver,
        private bool $allowPrivateHosts,
    ) {}

    /** @throws UnsafeWebhookUrl */
    public function check(string $url): ResolvedUrl
    {
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw new UnsafeWebhookUrl('The URL is not a valid absolute URL.');
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'https' && ! ($scheme === 'http' && $this->allowPrivateHosts)) {
            throw new UnsafeWebhookUrl('Webhook URLs must use https.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new UnsafeWebhookUrl('Webhook URLs must not contain credentials.');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $hostIsIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $addresses = $hostIsIp ? [$host] : $this->resolver->resolve($host);

        if ($addresses === []) {
            throw new UnsafeWebhookUrl("The host {$host} does not resolve.");
        }

        if (! $this->allowPrivateHosts) {
            foreach ($addresses as $ip) {
                if (! self::isPublic($ip)) {
                    throw new UnsafeWebhookUrl("The host {$host} resolves to a private or reserved address.");
                }
            }
        }

        return new ResolvedUrl($host, $port, $addresses[0], $hostIsIp);
    }

    public static function isPublic(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        foreach (self::BLOCKED_CIDRS as $cidr) {
            if (self::inCidr($ip, $cidr)) {
                return false;
            }
        }

        return true;
    }

    private static function inCidr(string $ip, string $cidr): bool
    {
        [$network, $bits] = explode('/', $cidr);
        $ipBytes = @inet_pton($ip);
        $networkBytes = @inet_pton($network);

        if ($ipBytes === false || $networkBytes === false || strlen($ipBytes) !== strlen($networkBytes)) {
            return false;
        }

        $bits = (int) $bits;
        $fullBytes = intdiv($bits, 8);
        if (substr($ipBytes, 0, $fullBytes) !== substr($networkBytes, 0, $fullBytes)) {
            return false;
        }

        $remaining = $bits % 8;
        if ($remaining === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remaining)) & 0xFF;

        return (ord($ipBytes[$fullBytes]) & $mask) === (ord($networkBytes[$fullBytes]) & $mask);
    }
}
