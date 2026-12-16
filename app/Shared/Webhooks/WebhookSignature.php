<?php

declare(strict_types=1);

namespace App\Shared\Webhooks;

/**
 * Webhook signatures: header `X-Signature: t=<unix seconds>,v1=<hex HMAC-SHA256 of "<t>.<raw body>">`.
 * Used by the sender (Webhooks module) and documented for receivers; verify() is what an agency
 * would run, with a tolerance window against replays.
 */
final class WebhookSignature
{
    public const string HEADER = 'X-Signature';

    public const int DEFAULT_TOLERANCE_SECONDS = 300;

    public static function header(string $secret, string $body, int $timestamp): string
    {
        return 't='.$timestamp.',v1='.self::hmac($secret, $body, $timestamp);
    }

    public static function verify(string $header, string $body, string $secret, int $now, int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS): bool
    {
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === [] || abs($now - $timestamp) > $toleranceSeconds) {
            return false;
        }

        $expected = self::hmac($secret, $body, $timestamp);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    private static function hmac(string $secret, string $body, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }
}
