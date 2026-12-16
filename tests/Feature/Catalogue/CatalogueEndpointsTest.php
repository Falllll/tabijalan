<?php

declare(strict_types=1);

use Database\Seeders\CatalogueSeeder;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function (): void {
    $this->seed(CatalogueSeeder::class);
});

describe('authentication', function (): void {
    it('returns 401 problem+json without a token', function (string $uri, array $headers): void {
        $this->get($uri, $headers)
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('X-Request-Id')
            ->assertJsonPath('type', 'urn:tabijalan:problem:unauthenticated')
            ->assertJsonPath('status', 401);
    })->with([
        '/v1/regions',
        '/v1/destinations',
        '/v1/destinations/kyoto',
    ])->with([
        'with Accept: application/json' => [['Accept' => 'application/json']],
        'without an Accept header' => [[]],
        'browser-style Accept: text/html' => [['Accept' => 'text/html']],
    ]);

    // Regression: the framework default sends guests to route('login'), which does not exist
    // in this API-only app and used to turn a missing token into a 500.
    it('never answers a missing token with a 500 about a login route', function (): void {
        $response = $this->get('/v1/destinations', ['Accept' => 'text/html']);

        expect($response->status())->toBe(401)
            ->and((string) $response->getContent())->not->toContain('login');
    });

    it('returns 401 for an unknown or malformed token', function (string $token): void {
        $this->getJson('/v1/regions', bearer($token))
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json');
    })->with([
        'unknown id' => ['999|'.str_repeat('a', 40)],
        'no id' => ['not-a-real-token'],
    ]);

    it('returns 401 for a revoked token', function (): void {
        $token = issueToken(['catalogue:read']);
        PersonalAccessToken::query()->delete();

        $this->getJson('/v1/regions', bearer($token))->assertUnauthorized();
    });

    it('returns 403 problem+json when the token lacks catalogue:read', function (string $uri): void {
        $token = issueToken(['plans:read', 'plans:write']);

        $this->getJson($uri, bearer($token))
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:tabijalan:problem:forbidden')
            ->assertJsonPath('detail', 'This token lacks the required ability: catalogue:read.')
            ->assertJsonPath('status', 403);
    })->with(['/v1/regions', '/v1/destinations', '/v1/destinations/kyoto']);
});

describe('GET /v1/regions', function (): void {
    it('lists regions with their currency', function (): void {
        $this->getJson('/v1/regions', bearer(issueToken(['catalogue:read'])))
            ->assertOk()
            ->assertExactJson(['data' => [
                ['code' => 'ID', 'name' => 'Indonesia', 'currency' => 'IDR'],
                ['code' => 'JP', 'name' => 'Japan', 'currency' => 'JPY'],
            ]]);
    });
});

describe('GET /v1/destinations', function (): void {
    it('lists all 12 destinations without filters', function (): void {
        $this->getJson('/v1/destinations', bearer(issueToken()))
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonStructure(['data' => [['slug', 'name', 'region', 'timezone', 'location' => ['latitude', 'longitude'], 'airportCode', 'tags', 'bestMonths']]]);
    });

    it('filters by region', function (): void {
        $slugs = collect($this->getJson('/v1/destinations?region=ID', bearer(issueToken()))->assertOk()->json('data'))->pluck('slug')->sort()->values()->all();

        expect($slugs)->toBe(['bandung', 'jakarta', 'labuan-bajo', 'lombok', 'ubud', 'yogyakarta']);
    });

    it('filters by region and tag', function (): void {
        $response = $this->getJson('/v1/destinations?region=JP&tag=beach', bearer(issueToken()))->assertOk();

        expect(collect($response->json('data'))->pluck('slug')->all())->toBe(['naha']);
    });

    it('filters by best month', function (): void {
        $response = $this->getJson('/v1/destinations?month=2', bearer(issueToken()))->assertOk();

        expect(collect($response->json('data'))->pluck('slug')->all())->toBe(['sapporo']);
    });

    it('combines every filter', function (): void {
        $response = $this->getJson('/v1/destinations?region=ID&tag=beach&month=4', bearer(issueToken()))->assertOk();

        expect(collect($response->json('data'))->pluck('slug')->all())->toBe(['labuan-bajo']);
    });

    it('rejects invalid filters with 422 problem+json and field errors', function (string $query, string $field): void {
        $this->getJson('/v1/destinations?'.$query, bearer(issueToken()))
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:tabijalan:problem:validation-failed')
            ->assertJsonStructure(['errors' => [$field]]);
    })->with([
        'unknown region' => ['region=FR', 'region'],
        'lower-case region' => ['region=jp', 'region'],
        'unknown tag' => ['tag=skiing', 'tag'],
        'month 0' => ['month=0', 'month'],
        'month 13' => ['month=13', 'month'],
        'month text' => ['month=may', 'month'],
        'array instead of string' => ['tag[]=food', 'tag'],
    ]);
});

describe('GET /v1/destinations/{slug}', function (): void {
    it('shows a destination with airport, climate, daily costs and attractions', function (): void {
        $response = $this->getJson('/v1/destinations/ubud', bearer(issueToken(['catalogue:read'])))
            ->assertOk()
            ->assertJsonPath('data.slug', 'ubud')
            ->assertJsonPath('data.timezone', 'Asia/Makassar')
            ->assertJsonPath('data.airport.code', 'DPS')
            ->assertJsonPath('data.dailyCostPerPerson.mid', ['amount' => 450000, 'currency' => 'IDR', 'priceSource' => 'simulated'])
            ->assertJsonCount(12, 'data.climateNormals')
            ->assertJsonPath('data.climateNormals.0.month', 1)
            ->assertJsonStructure(['data' => ['attractions' => [['id', 'name', 'tags', 'isIndoor', 'durationMinutes', 'ticket' => ['amount', 'currency', 'priceSource']]]]]);

        expect($response->json('data.attractions'))->not->toBeEmpty()
            // M6: photo is present but null until photos:refresh runs with an Unsplash key.
            ->and($response->json())->toHaveKey('data.photo')
            ->and($response->json('data.photo'))->toBeNull();
    });

    it('returns 404 problem+json for an unknown slug', function (): void {
        $this->getJson('/v1/destinations/atlantis', bearer(issueToken()))
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:tabijalan:problem:not-found');
    });
});
