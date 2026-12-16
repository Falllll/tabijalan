<?php

declare(strict_types=1);

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\LimitRequestBody;
use App\Http\Problems\ProblemResponse;
use App\Modules\Agencies\Http\Middleware\RecordUsage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        apiPrefix: 'v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(AssignRequestId::class);

        // Every /v1 route: a 64 KB body limit, and usage metering (terminable, after the response).
        $middleware->api(append: [LimitRequestBody::class, RecordUsage::class]);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        // API-only app: there is no login page. The framework default redirects guests to
        // route('login'), which throws "Route [login] not defined" (a 500) whenever a client
        // calls without "Accept: application/json". Returning null makes it a plain 401.
        $middleware->redirectGuestsTo(static fn (): ?string => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('v1', 'v1/*')) {
                return null;
            }

            return ProblemResponse::fromThrowable($exception, (bool) config('app.debug'));
        });
    })->create();
