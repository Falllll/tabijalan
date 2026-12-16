<?php

declare(strict_types=1);

use App\Modules\Webhooks\Security\HostResolver;
use App\Modules\Webhooks\Security\UnsafeWebhookUrl;
use App\Modules\Webhooks\Security\UrlGuard;

/** @param  array<string, list<string>>  $dns */
function urlGuard(array $dns, bool $allowPrivate = false): UrlGuard
{
    return new UrlGuard(new class($dns) implements HostResolver
    {
        /** @param  array<string, list<string>>  $dns */
        public function __construct(private array $dns) {}

        public function resolve(string $host): array
        {
            return $this->dns[$host] ?? [];
        }
    }, $allowPrivate);
}

it('accepts https URLs whose every address is public, and pins the checked address', function (): void {
    $resolved = urlGuard(['hooks.example.com' => ['93.184.215.14', '2606:2800:21f:cb07:6820:80da:af6b:8b2c']])
        ->check('https://hooks.example.com/tabijalan?x=1');

    expect($resolved->ip)->toBe('93.184.215.14')
        ->and($resolved->port)->toBe(443)
        ->and($resolved->curlResolve())->toBe('hooks.example.com:443:93.184.215.14');
});

it('refuses private, reserved, loopback, link-local and mapped addresses', function (string $ip): void {
    expect(fn () => urlGuard(['evil.example' => [$ip]])->check('https://evil.example/hook'))
        ->toThrow(UnsafeWebhookUrl::class);
})->with([
    '127.0.0.1', '10.1.2.3', '172.16.0.1', '192.168.1.1', '169.254.169.254', '100.64.0.1', '0.0.0.0',
    '198.18.0.1', '224.0.0.1', '255.255.255.255', '192.0.2.10',
    '::1', '::', 'fe80::1', 'fc00::1', 'fd12:3456::1', '::ffff:127.0.0.1', '::ffff:10.0.0.1', '64:ff9b::a00:1', '2001:db8::1', 'ff02::1',
]);

it('refuses a host when any one of its addresses is private (DNS rebinding with mixed answers)', function (): void {
    expect(fn () => urlGuard(['mixed.example' => ['93.184.215.14', '127.0.0.1']])->check('https://mixed.example/'))
        ->toThrow(UnsafeWebhookUrl::class, 'private or reserved');
});

it('refuses IP literals in private ranges, http, credentials and hosts that do not resolve', function (): void {
    $guard = urlGuard(['hooks.example.com' => ['93.184.215.14']]);

    expect(fn () => $guard->check('https://127.0.0.1/hook'))->toThrow(UnsafeWebhookUrl::class)
        ->and(fn () => $guard->check('https://[::1]/hook'))->toThrow(UnsafeWebhookUrl::class)
        ->and(fn () => $guard->check('http://hooks.example.com/hook'))->toThrow(UnsafeWebhookUrl::class, 'https')
        ->and(fn () => $guard->check('https://user:pass@hooks.example.com/'))->toThrow(UnsafeWebhookUrl::class, 'credentials')
        ->and(fn () => $guard->check('https://nowhere.example/'))->toThrow(UnsafeWebhookUrl::class, 'does not resolve')
        ->and(fn () => $guard->check('not a url'))->toThrow(UnsafeWebhookUrl::class);
});

it('allows http and private hosts only with the local-only switch', function (): void {
    $resolved = urlGuard(['localhost' => ['127.0.0.1']], allowPrivate: true)->check('http://localhost:8000/capture/abc');

    expect($resolved->ip)->toBe('127.0.0.1')->and($resolved->port)->toBe(8000);
});
