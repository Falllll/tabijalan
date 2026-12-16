<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\File;

it('has one Bruno request for every /v1 route and keeps the token out of the repo', function (): void {
    $requests = [];
    foreach (File::allFiles(base_path('bruno')) as $file) {
        if ($file->getExtension() !== 'bru' || str_contains($file->getRelativePath(), 'environments')) {
            continue;
        }

        $content = $file->getContents();
        preg_match('/^(get|post|patch|put|delete) \{\s*\n\s*url: \{\{baseUrl\}\}(\S+)/m', $content, $match);
        expect($match)->not->toBeEmpty("{$file->getFilename()} has no method/url block");

        $path = preg_replace('/\{\{\w+\}\}/', '{x}', parse_url($match[2], PHP_URL_PATH) ?: '');
        $requests[] = strtoupper($match[1]).' '.$path;
    }

    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'v1/'))
        ->flatMap(fn (Route $route) => collect($route->methods())
            ->reject(fn (string $method): bool => $method === 'HEAD')
            ->map(fn (string $method): string => $method.' /'.preg_replace('/\{\w+\}/', '{x}', $route->uri())))
        ->all();

    // Concrete slugs in the collection (e.g. /v1/destinations/kyoto) match their {slug} route.
    $normalised = array_map(fn (string $r): string => preg_replace('#^GET /v1/destinations/[a-z-]+$#', 'GET /v1/destinations/{x}', $r), $requests);

    expect(array_values(array_diff($routes, $normalised)))->toBe([])
        ->and(File::get(base_path('bruno/environments/Local.bru')))->toContain("vars:secret [\n  token\n]")
        ->not->toMatch('/token:\s*\S/');
});
