<?php

declare(strict_types=1);

namespace App\Shared\Problems;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A client error with its own problem type slug (urn:tabijalan:problem:<slug>).
 * Modules throw it; the app's renderer turns it into application/problem+json.
 * It is an HttpException, so the framework does not report it as a server error.
 */
final class ProblemException extends HttpException
{
    /**
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers  e.g. Retry-After
     */
    public function __construct(
        int $status,
        public readonly string $slug,
        public readonly string $title,
        public readonly string $detail,
        public readonly array $extra = [],
        array $headers = [],
    ) {
        parent::__construct($status, $detail, null, $headers);
    }
}
