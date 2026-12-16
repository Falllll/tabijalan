<?php

declare(strict_types=1);

use App\Modules\Agencies\Enums\Tier;
use App\Modules\Agencies\Jobs\PruneUsage;
use App\Modules\Agencies\Models\Agency;
use App\Modules\Agencies\Usage\UsageEvent;
use Carbon\CarbonImmutable;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

describe('usage', function (): void {
    it('records one event per authenticated /v1 request and reports it on GET /v1/usage', function (): void {
        $this->seed(CatalogueSeeder::class);
        $agency = Agency::factory()->create();
        $token = issueToken(null, $agency);

        $this->getJson('/v1/regions', bearer($token))->assertOk();
        $this->getJson('/v1/regions', bearer($token))->assertOk();
        $this->getJson('/v1/destinations/nowhere', bearer($token))->assertNotFound();
        app('auth')->forgetGuards();
        $this->getJson('/v1/regions')->assertUnauthorized(); // not metered

        expect(UsageEvent::query()->where('agency_id', $agency->id)->pluck('endpoint')->all())
            ->toBe(['regions.index', 'regions.index', 'destinations.show']);

        $usage = $this->getJson('/v1/usage', bearer($token))->assertOk();
        expect($usage->json('data.tier'))->toBe('free')
            ->and($usage->json('data.limits'))->toBe(['requestsPerMinute' => 60, 'plansPerMonth' => 500])
            ->and($usage->json('data.plansThisMonth'))->toMatchArray(['count' => 0, 'remaining' => 500])
            ->and($usage->json('data.byEndpoint'))->toBe([
                ['endpoint' => 'destinations.show', 'requests' => 1, 'errors' => 1],
                ['endpoint' => 'regions.index', 'requests' => 2, 'errors' => 0],
            ])
            ->and($usage->json('data.byDay.0'))->toMatchArray(['requests' => 3, 'errors' => 1]);

        $this->getJson('/v1/usage', bearer(issueToken(['plans:read'])))->assertForbidden();
    });

    it('rolls events older than 30 days into usage_daily and keeps reporting them', function (): void {
        CarbonImmutable::setTestNow('2027-02-20 10:00:00');
        $agency = Agency::factory()->create();
        $event = fn (string $at, string $endpoint, int $status) => (new UsageEvent)->forceFill([
            'agency_id' => $agency->id, 'endpoint' => $endpoint, 'status' => $status, 'duration_ms' => 10, 'created_at' => CarbonImmutable::parse($at),
        ])->save();
        $event('2027-01-01 08:00:00', 'plans.store', 201);
        $event('2027-01-01 09:00:00', 'plans.store', 422);
        $event('2027-01-02 09:00:00', 'regions.index', 200);
        $event('2027-02-19 09:00:00', 'regions.index', 200);

        (new PruneUsage)->handle();
        (new PruneUsage)->handle(); // idempotent

        expect(UsageEvent::query()->count())->toBe(1)
            ->and(DB::table('usage_daily')->orderBy('date')->orderBy('endpoint')->get(['date', 'endpoint', 'requests', 'errors', 'total_duration_ms'])->map(fn ($r) => (array) $r)->all())
            ->toBe([
                ['date' => '2027-01-01', 'endpoint' => 'plans.store', 'requests' => 2, 'errors' => 1, 'total_duration_ms' => 20],
                ['date' => '2027-01-02', 'endpoint' => 'regions.index', 'requests' => 1, 'errors' => 0, 'total_duration_ms' => 10],
            ]);
    });
});

describe('rate limits', function (): void {
    it('allows 60 requests a minute on free and answers the 61st with 429 problem+json and Retry-After', function (): void {
        $this->seed(CatalogueSeeder::class);
        $token = issueToken();
        $other = issueToken();

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/v1/regions', bearer($token))->assertOk();
        }

        $this->getJson('/v1/regions', bearer($token))
            ->assertStatus(429)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('Retry-After')
            ->assertJsonPath('type', 'urn:tabijalan:problem:rate-limited');
        // Limits are per agency.
        $this->getJson('/v1/regions', bearer($other))->assertOk();
    });

    it('gives pro agencies 600 a minute', function (): void {
        $this->seed(CatalogueSeeder::class);
        $token = issueToken(null, Agency::factory()->create(['tier' => Tier::Pro]));

        for ($i = 0; $i < 61; $i++) {
            $this->getJson('/v1/regions', bearer($token))->assertOk();
        }
        $this->getJson('/v1/regions', bearer($token))->assertOk()->assertHeader('X-RateLimit-Limit', '600');
    });
});

describe('plan quota', function (): void {
    /** @return array<string, mixed> */
    function quotaBody(): array
    {
        return [
            'region' => 'JP', 'origin' => 'CGK', 'startDate' => '2027-03-03', 'days' => 4, 'travellers' => 2,
            'budget' => ['amount' => 45000000, 'currency' => 'IDR'], 'interests' => ['culture'], 'pace' => 'normal', 'hotelTier' => 'mid',
        ];
    }

    /** Copies a stored plan row until the agency has $total plans this month. */
    function fillQuota(string $planId, int $total): void
    {
        $row = (array) DB::table('plans')->where('id', $planId)->first();
        $have = DB::table('plans')->where('agency_id', $row['agency_id'])->count();
        for ($i = $have; $i < $total; $i++) {
            DB::table('plans')->insert(['id' => (string) Str::uuid7(), 'idempotency_key' => 'filler-'.$i] + $row);
        }
    }

    it('stops free agencies at 500 new plans a month with 429 plan-quota-exceeded; replays still work', function (): void {
        CarbonImmutable::setTestNow('2027-01-10 09:20:00');
        $this->seed(DatabaseSeeder::class);
        $token = issueToken();

        $first = $this->postJson('/v1/plans', quotaBody(), bearer($token) + ['Idempotency-Key' => 'quota-0001'])->assertCreated();
        fillQuota($first->json('data.id'), 500);

        $this->postJson('/v1/plans', quotaBody(), bearer($token) + ['Idempotency-Key' => 'quota-0002'])
            ->assertStatus(429)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('Retry-After', (string) CarbonImmutable::parse('2027-01-10 09:20:00')->diffInSeconds('2027-02-01 00:00:00'))
            ->assertJsonPath('type', 'urn:tabijalan:problem:plan-quota-exceeded')
            ->assertJsonPath('quota', 500)
            ->assertJsonPath('resetsAt', '2027-02-01T00:00:00Z');

        // The idempotent replay of an earlier request does not count and is not blocked.
        $this->postJson('/v1/plans', quotaBody(), bearer($token) + ['Idempotency-Key' => 'quota-0001'])
            ->assertOk()->assertJsonPath('data.id', $first->json('data.id'));

        $this->getJson('/v1/usage', bearer($token))->assertJsonPath('data.plansThisMonth.remaining', 0);

        // A new month resets the count.
        CarbonImmutable::setTestNow('2027-02-01 00:00:01');
        $this->postJson('/v1/plans', quotaBody(), bearer($token) + ['Idempotency-Key' => 'quota-0003'])->assertCreated();
    });

    it('has no quota on pro', function (): void {
        CarbonImmutable::setTestNow('2027-01-10 09:20:00');
        $this->seed(DatabaseSeeder::class);
        $token = issueToken(null, Agency::factory()->create(['tier' => Tier::Pro]));

        $first = $this->postJson('/v1/plans', quotaBody(), bearer($token) + ['Idempotency-Key' => 'quota-pro-01'])->assertCreated();
        fillQuota($first->json('data.id'), 600);
        $this->postJson('/v1/plans', quotaBody(), bearer($token) + ['Idempotency-Key' => 'quota-pro-02'])->assertCreated();
    });
});

it('refuses request bodies over 64 KB with 413 problem+json', function (): void {
    $token = issueToken();

    $this->postJson('/v1/plans', ['padding' => str_repeat('a', 70_000)], bearer($token) + ['Idempotency-Key' => 'big-00001'])
        ->assertStatus(413)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'urn:tabijalan:problem:payload-too-large');
});

describe('token commands', function (): void {
    it('lists tokens without secrets and revokes one by name', function (): void {
        $agency = Agency::factory()->create(['name' => 'Nusantara Trips']);
        $keep = $agency->createToken('crm', ['plans:read'])->plainTextToken;
        $revoke = $agency->createToken('old-laptop', ['plans:read'])->plainTextToken;

        $this->artisan('agency:tokens', ['agency' => $agency->id])
            ->expectsOutputToContain('crm')
            ->expectsOutputToContain('old-laptop')
            ->doesntExpectOutputToContain(explode('|', $keep)[1])
            ->assertSuccessful();

        $this->artisan('agency:revoke-token', ['agency' => $agency->id, 'tokenName' => 'old-laptop'])
            ->expectsOutputToContain('Revoked 1 token')
            ->assertSuccessful();
        $this->artisan('agency:revoke-token', ['agency' => $agency->id, 'tokenName' => 'old-laptop'])->assertFailed();
        $this->artisan('agency:tokens', ['agency' => (string) Str::uuid7()])->assertFailed();

        $this->getJson('/v1/plans', bearer($revoke))->assertUnauthorized();
        $this->getJson('/v1/plans', bearer($keep))->assertOk();
    });
});
