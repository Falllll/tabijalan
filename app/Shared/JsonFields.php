<?php

declare(strict_types=1);

namespace App\Shared;

/**
 * Typed reads from decoded JSON (external API bodies), by dot path. A missing or wrongly typed
 * field reads as null, so parsers decide explicitly what is required.
 */
final class JsonFields
{
    public static function get(mixed $data, string $path): mixed
    {
        foreach (explode('.', $path) as $segment) {
            if (! is_array($data) || ! array_key_exists($segment, $data)) {
                return null;
            }

            $data = $data[$segment];
        }

        return $data;
    }

    public static function string(mixed $data, string $path): ?string
    {
        $value = self::get($data, $path);

        return is_string($value) && $value !== '' ? $value : null;
    }

    public static function int(mixed $data, string $path): ?int
    {
        $value = self::get($data, $path);

        return match (true) {
            is_int($value) => $value,
            is_float($value) => (int) round($value),
            is_string($value) && is_numeric($value) => (int) round((float) $value),
            default => null,
        };
    }

    public static function float(mixed $data, string $path): ?float
    {
        $value = self::get($data, $path);

        return match (true) {
            is_int($value), is_float($value) => (float) $value,
            is_string($value) && is_numeric($value) => (float) $value,
            default => null,
        };
    }

    /** @return list<mixed> */
    public static function list(mixed $data, string $path): array
    {
        $value = self::get($data, $path);

        return is_array($value) && array_is_list($value) ? $value : [];
    }
}
