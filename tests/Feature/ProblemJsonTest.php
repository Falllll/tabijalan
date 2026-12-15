<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware('api')->prefix('v1')->group(function (): void {
        Route::post('/_test/validate', fn (Request $request) => $request->validate(['region' => ['required', 'in:JP,ID']]));
        Route::get('/_test/boom', fn () => throw new RuntimeException('secret internals'));
        Route::get('/_test/limited', fn () => 'ok')->middleware('throttle:1,1');
    });
});

it('returns problem+json for an unknown route', function (): void {
    $this->getJson('/v1/nope')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['title' => 'Not found.', 'status' => 404])
        ->assertJsonStructure(['type', 'title', 'status', 'detail']);
});

it('returns problem+json with field errors for validation failures', function (): void {
    $this->postJson('/v1/_test/validate', ['region' => 'FR'])
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 422)
        ->assertJsonPath('type', 'https://errors.travel-planner.local/validation-failed')
        ->assertJsonStructure(['errors' => ['region']]);
});

it('returns problem+json for a wrong method', function (): void {
    $this->deleteJson('/v1/health')
        ->assertStatus(405)
        ->assertJsonPath('title', 'Method not allowed.');
});

it('hides exception messages when debug is off', function (): void {
    config()->set('app.debug', false);

    $response = $this->getJson('/v1/_test/boom')
        ->assertStatus(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('detail', 'Something went wrong on our side.');

    expect($response->getContent())->not->toContain('secret internals');
});

it('keeps rate limit headers on 429 problems', function (): void {
    $this->getJson('/v1/_test/limited')->assertOk();

    $this->getJson('/v1/_test/limited')
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After')
        ->assertJsonPath('type', 'https://errors.travel-planner.local/rate-limited');
});

it('carries the request id on error responses too', function (): void {
    $this->getJson('/v1/nope')->assertHeader('X-Request-Id');
});
