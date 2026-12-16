<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;

/** Routes that are public on purpose. Anything else under /v1 needs a token and an ability. */
const PUBLIC_V1_ROUTES = ['v1/health'];

it('protects every /v1 route with auth:sanctum and a token ability', function (): void {
    $routes = collect(Router::getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'v1/') && ! in_array($route->uri(), PUBLIC_V1_ROUTES, true));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        $middleware = $route->gatherMiddleware();

        expect(in_array('auth:sanctum', $middleware, true))->toBeTrue("{$route->uri()} must require auth:sanctum")
            ->and(collect($middleware)->contains(fn (string $m): bool => str_starts_with($m, 'abilities:') || str_starts_with($m, 'ability:')))
            ->toBeTrue("{$route->uri()} must check a token ability")
            ->and(in_array('throttle:agency', $middleware, true))->toBeTrue("{$route->uri()} must be rate limited per agency");
    }
});
