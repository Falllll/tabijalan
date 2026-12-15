<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Middleware;

use App\Shared\Problems\ProblemException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * POST /v1/plans must carry Idempotency-Key: 8-128 characters of [A-Za-z0-9._-].
 * Checked before the body is validated, so a missing key is always a 400.
 */
final class RequireIdempotencyKey
{
    public const string HEADER = 'Idempotency-Key';

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->headers->get(self::HEADER);

        if ($key === null || $key === '') {
            throw self::problem('Send an "Idempotency-Key" header (8-128 characters of A-Z, a-z, 0-9, ".", "_", "-") so a retried request cannot create a second plan.');
        }

        if (preg_match('/\A[A-Za-z0-9._-]{8,128}\z/', $key) !== 1) {
            throw self::problem('The "Idempotency-Key" header must be 8-128 characters of A-Z, a-z, 0-9, ".", "_", "-".');
        }

        /** @var Response */
        return $next($request);
    }

    private static function problem(string $detail): ProblemException
    {
        return new ProblemException(400, 'idempotency-key-invalid', 'Missing or invalid Idempotency-Key.', $detail);
    }
}
