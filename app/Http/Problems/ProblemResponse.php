<?php

declare(strict_types=1);

namespace App\Http\Problems;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * RFC 9457 problem details (application/problem+json) for every /v1 error.
 */
final class ProblemResponse
{
    public const string CONTENT_TYPE = 'application/problem+json';

    private const string TYPE_BASE = 'https://errors.travel-planner.local/';

    public static function fromThrowable(Throwable $exception, bool $debug): JsonResponse
    {
        return match (true) {
            $exception instanceof ValidationException => self::make(
                422,
                'validation-failed',
                'The request is invalid.',
                'One or more fields failed validation.',
                ['errors' => $exception->errors()],
            ),
            $exception instanceof AuthenticationException => self::make(
                401,
                'unauthenticated',
                'Authentication required.',
                'Send a valid API token as "Authorization: Bearer <token>".',
            ),
            $exception instanceof AuthorizationException => self::make(
                403,
                'forbidden',
                'Not allowed.',
                'This token is not allowed to perform this action.',
            ),
            $exception instanceof ModelNotFoundException => self::make(
                404,
                'not-found',
                'Not found.',
                'The requested resource does not exist.',
            ),
            $exception instanceof HttpExceptionInterface => self::fromHttpException($exception),
            default => self::make(
                500,
                'server-error',
                'Server error.',
                $debug ? $exception->getMessage() : 'Something went wrong on our side.',
            ),
        };
    }

    /**
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers
     */
    public static function make(int $status, string $slug, string $title, string $detail, array $extra = [], array $headers = []): JsonResponse
    {
        return new JsonResponse(
            [
                'type' => self::TYPE_BASE.$slug,
                'title' => $title,
                'status' => $status,
                'detail' => $detail,
                ...$extra,
            ],
            $status,
            ['Content-Type' => self::CONTENT_TYPE, ...$headers],
        );
    }

    private static function fromHttpException(HttpExceptionInterface $exception): JsonResponse
    {
        $status = $exception->getStatusCode();
        $headers = self::stringHeaders($exception->getHeaders());

        [$slug, $title] = match ($status) {
            404 => ['not-found', 'Not found.'],
            405 => ['method-not-allowed', 'Method not allowed.'],
            429 => ['rate-limited', 'Too many requests.'],
            default => ['http-'.$status, Response::$statusTexts[$status] ?? 'Error'],
        };

        $message = $exception->getMessage();
        $detail = $status === 429
            ? 'Rate limit exceeded. Retry after the number of seconds in the Retry-After header.'
            : ($message !== '' ? $message : $title);

        return self::make($status, $slug, $title, $detail, [], $headers);
    }

    /**
     * Keep headers such as Retry-After and X-RateLimit-* from the exception.
     *
     * @param  array<array-key, mixed>  $headers
     * @return array<string, string>
     */
    private static function stringHeaders(array $headers): array
    {
        $clean = [];

        foreach ($headers as $name => $value) {
            if (! is_string($name)) {
                continue;
            }

            if (is_int($value) || is_string($value)) {
                $clean[$name] = (string) $value;
            }
        }

        return $clean;
    }
}
