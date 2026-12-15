<?php

declare(strict_types=1);
use Illuminate\Support\Str;

it('reports health under /v1', function (): void {
    $this->getJson('/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok', 'checks' => ['database' => 'ok'], 'version' => 'v1']);
});

it('adds a request id to every response', function (): void {
    $id = $this->getJson('/v1/health')->headers->get('X-Request-Id');

    expect($id)->toBeString()->and(Str::isUuid((string) $id))->toBeTrue();
});

it('keeps a well-formed request id from the caller', function (): void {
    $this->getJson('/v1/health', ['X-Request-Id' => 'agency-trace-0001'])
        ->assertHeader('X-Request-Id', 'agency-trace-0001');
});

it('replaces a malformed request id', function (string $incoming): void {
    $id = $this->getJson('/v1/health', ['X-Request-Id' => $incoming])->headers->get('X-Request-Id');

    expect($id)->not->toBe($incoming)
        ->and(Str::isUuid((string) $id))->toBeTrue();
})->with([
    'too short' => ['abc'],
    'header injection' => ["abc12345\r\nX-Evil: 1"],
    'too long' => [str_repeat('a', 65)],
]);
