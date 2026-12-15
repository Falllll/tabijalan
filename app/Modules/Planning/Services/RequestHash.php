<?php

declare(strict_types=1);

namespace App\Modules\Planning\Services;

/**
 * sha256 of a request body normalised by sorting object keys at every level.
 * List order is kept: ["food","culture"] and ["culture","food"] are different requests.
 */
final class RequestHash
{
    /** @param  array<array-key, mixed>  $body */
    public static function of(array $body): string
    {
        return hash('sha256', (string) json_encode(self::normalise($body), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    private static function normalise(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map(self::normalise(...), $value);

        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return $value;
    }
}
