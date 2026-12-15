<?php

declare(strict_types=1);

use App\Modules\Agencies\Enums\Ability;
use App\Modules\Agencies\Models\Agency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Issues a real Sanctum token (stored hashed, like agency:create does) and returns its
 * plain-text value, so tests go through the same bearer-token path as agencies do.
 *
 * @param  list<string>|null  $abilities  null = every ability
 */
function issueToken(?array $abilities = null, ?Agency $agency = null): string
{
    $agency ??= Agency::factory()->create();

    return $agency->createToken('test', $abilities ?? Ability::values())->plainTextToken;
}

/** @return array<string, string> */
function bearer(string $token): array
{
    // Each request must authenticate on its own: forget the guard's cached user.
    app('auth')->forgetGuards();

    return ['Authorization' => 'Bearer '.$token];
}
