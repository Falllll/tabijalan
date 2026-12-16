<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Photos;

/** Unsplash attribution: "Photo by <name> on Unsplash", both links with utm_source=<app>&utm_medium=referral. */
final class Attribution
{
    public static function withUtm(string $url, string $appName): string
    {
        $separator = str_contains($url, '?') ? '&' : '?';

        return $url.$separator.http_build_query(['utm_source' => $appName, 'utm_medium' => 'referral']);
    }
}
