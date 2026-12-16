<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

it('keeps openapi.json in sync with the routes (run "php artisan scramble:export" after API changes)', function (): void {
    $path = storage_path('framework/testing/openapi-'.getmypid().'.json');
    File::ensureDirectoryExists(dirname($path));

    try {
        $this->artisan('scramble:export', ['--path' => $path])->assertSuccessful();

        $generated = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $committed = json_decode((string) file_get_contents(base_path('openapi.json')), true, flags: JSON_THROW_ON_ERROR);

        expect($generated)->toBe($committed, 'openapi.json is out of date: run "php artisan scramble:export".');
    } finally {
        File::delete($path);
    }
});

it('documents every /v1 route, bearer auth and problem+json errors', function (): void {
    $spec = json_decode((string) file_get_contents(base_path('openapi.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($spec['components']['securitySchemes'])->toHaveKey('http')
        ->and($spec['components']['schemas'])->toHaveKeys(['Problem', 'ValidationProblem'])
        ->and($spec['paths']['/health']['get']['security'])->toBe([])
        ->and(array_keys($spec['paths']))->toContain('/plans', '/plans/{id}', '/webhooks', '/usage', '/conditions')
        ->and($spec['paths']['/plans']['post']['responses']['422'])->toBe(['$ref' => '#/components/responses/ValidationException'])
        ->and($spec['components']['responses']['ValidationException']['content'])->toHaveKey('application/problem+json')
        ->and($spec['paths']['/plans']['post']['responses']['429']['content'])->toHaveKey('application/problem+json');

    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'v1/'))
        ->map(fn ($route) => '/'.substr($route->uri(), 3))
        ->unique()->values()->all();
    expect(array_diff($routes, array_keys($spec['paths'])))->toBe([]);
});

it('serves the docs UI only in the local environment', function (): void {
    expect(app()->environment())->toBe('testing');
    $this->get('/docs/api')->assertForbidden();
    $this->get('/docs/api.json')->assertForbidden();
});
