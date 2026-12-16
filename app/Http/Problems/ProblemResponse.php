<?php

declare(strict_types=1);

namespace App\Http\Problems;

use App\Shared\Problems\ProblemException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * RFC 9457 problem details (application/problem+json) for every /v1 error.
 */
final class ProblemResponse
{
    public const string CONTENT_TYPE = 'application/problem+json';

    private const string TYPE_BASE = 'urn:tabijalan:problem:';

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
            $exception instanceof ProblemException => self::make(
                $exception->getStatusCode(),
                $exception->slug,
                $exception->title,
                $exception->detail,
                $exception->extra,
                self::stringHeaders($exception->getHeaders()),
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
            401 => ['unauthenticated', 'Authentication required.'],
            403 => ['forbidden', 'Not allowed.'],
            404 => ['not-found', 'Not found.'],
            405 => ['method-not-allowed', 'Method not allowed.'],
            429 => ['rate-limited', 'Too many requests.'],
            default => ['http-'.$status, Response::$statusTexts[$status] ?? 'Error'],
        };

        $message = $exception->getMessage();
        $previous = $exception->getPrevious();

        $detail = match (true) {
            $status === 429 => 'Rate limit exceeded. Retry after the number of seconds in the Retry-After header.',
            // The framework turns AuthorizationException (and Sanctum's MissingAbilityException)
            // into an AccessDeniedHttpException before render callbacks run.
            $previous instanceof MissingAbilityException => 'This token lacks the required ability: '.implode(', ', self::stringList($previous->abilities())).'.',
            $status === 403 => 'This token is not allowed to perform this action.',
            // The framework turns ModelNotFoundException into a NotFoundHttpException whose message
            // names the model class and the id. Never echo it: a 404 must not reveal internals.
            $status === 404 => 'The requested resource does not exist.',
            default => $message !== '' ? $message : $title,
        };

        return self::make($status, $slug, $title, $detail, [], $headers);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return list<string>
     */
    private static function stringList(array $values): array
    {
        return array_values(array_filter($values, is_string(...)));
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
