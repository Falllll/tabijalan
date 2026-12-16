<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Problems\ProblemResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses request bodies over 64 KB with 413 problem+json, before anything parses them. Checks the
 * declared Content-Length and the body actually received (chunked uploads have no length).
 */
final class LimitRequestBody
{
    public const int MAX_BYTES = 65536;

    public function handle(Request $request, Closure $next): Response
    {
        $declared = $request->headers->get('Content-Length');

        if ((is_numeric($declared) && (int) $declared > self::MAX_BYTES) || strlen((string) $request->getContent()) > self::MAX_BYTES) {
            return ProblemResponse::make(413, 'payload-too-large', 'Request body too large.', 'Request bodies are limited to '.self::MAX_BYTES.' bytes (64 KB).');
        }

        /** @var Response */
        return $next($request);
    }
}
