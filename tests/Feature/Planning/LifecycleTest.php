<?php

declare(strict_types=1);

use App\Modules\Agencies\Models\Agency;
use App\Modules\Conditions\Contracts\WatchedDestinations;
use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Monitoring\PlanRechecker;
use App\Modules\Planning\Monitoring\SavedPlanDestinations;
use App\Shared\Events\PlanPriceChanged;
use App\Shared\Events\PlanRiskChanged;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
    CarbonImmutable::setTestNow('2027-01-10 09:20:00');
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

/** @param  array<string, mixed>  $overrides */
function lcPost(object $test, string $token, string $key, array $overrides = []): TestResponse
{
    return $test->postJson('/v1/plans', array_replace([
        'region' => 'JP', 'origin' => 'CGK', 'startDate' => '2027-03-03', 'days' => 6, 'travellers' => 2,
        'budget' => ['amount' => 45000000, 'currency' => 'IDR'], 'interests' => ['culture', 'food'], 'pace' => 'normal', 'hotelTier' => 'mid',
    ], $overrides), bearer($token) + ['Idempotency-Key' => $key])->assertCreated();
}

describe('PATCH /v1/plans/{id}', function (): void {
    it('saves, archives and sets or clears externalRef', function (): void {
        $token = issueToken();
        $id = lcPost($this, $token, 'life-0001')->assertJsonPath('data.status', 'quoted')->json('data.id');

        $this->patchJson("/v1/plans/{$id}", ['status' => 'saved', 'externalRef' => 'BOOK-42'], bearer($token))
            ->assertOk()->assertJsonPath('data.status', 'saved')->assertJsonPath('data.externalRef', 'BOOK-42');
        $plan = Plan::query()->withoutGlobalScopes()->findOrFail($id);
        expect($plan->monitored_price_minor)->toBe($plan->selling_price_minor);

        $this->patchJson("/v1/plans/{$id}", ['externalRef' => null], bearer($token))
            ->assertOk()->assertJsonPath('data.externalRef', null)->assertJsonPath('data.status', 'saved');
        $this->patchJson("/v1/plans/{$id}", ['status' => 'archived'], bearer($token))
            ->assertOk()->assertJsonPath('data.status', 'archived');
    });

    it('rejects other statuses, empty bodies and long refs with 422', function (): void {
        $token = issueToken();
        $id = lcPost($this, $token, 'life-0002')->json('data.id');

        foreach ([['status' => 'quoted'], ['status' => 'booked'], [], ['externalRef' => str_repeat('x', 65)]] as $body) {
            $this->patchJson("/v1/plans/{$id}", $body, bearer($token))
                ->assertStatus(422)->assertHeader('Content-Type', 'application/problem+json');
        }
    });

    it('is tenant-scoped and needs plans:write', function (): void {
        $id = lcPost($this, issueToken(), 'life-0003')->json('data.id');

        $this->patchJson("/v1/plans/{$id}", ['status' => 'saved'], bearer(issueToken()))->assertNotFound();
        $this->patchJson("/v1/plans/{$id}", ['status' => 'saved'], bearer(issueToken(['plans:read'])))->assertForbidden();
        expect(Plan::query()->withoutGlobalScopes()->findOrFail($id)->status->value)->toBe('quoted');
    });
});

describe('GET /v1/plans', function (): void {
    it('lists the agency\'s plans newest first with filters and cursor pagination', function (): void {
        $agency = Agency::factory()->create();
        $token = issueToken(null, $agency);
        $a = lcPost($this, $token, 'list-0001')->json('data.id');
        CarbonImmutable::setTestNow('2027-01-10 09:21:00');
        $b = lcPost($this, $token, 'list-0002', ['startDate' => '2027-04-07'])->json('data.id');
        CarbonImmutable::setTestNow('2027-01-10 09:22:00');
        $c = lcPost($this, $token, 'list-0003', ['startDate' => '2027-05-05'])->json('data.id');
        lcPost($this, issueToken(), 'list-0004'); // another agency
        $this->patchJson("/v1/plans/{$b}", ['status' => 'saved', 'externalRef' => 'CRM-7'], bearer($token))->assertOk();

        $page1 = $this->getJson('/v1/plans?limit=2', bearer($token))->assertOk()->assertJsonCount(2, 'data');
        expect(array_column($page1->json('data'), 'id'))->toBe([$c, $b])
            ->and($page1->json('data.0'))->toHaveKeys(['sellingPrice', 'riskLevel', 'startDate', 'status'])
            ->and($page1->json('data.0'))->not->toHaveKey('days')
            ->and($page1->json('meta.next_cursor'))->toBeString();

        $page2 = $this->getJson('/v1/plans?limit=2&cursor='.$page1->json('meta.next_cursor'), bearer($token))->assertOk();
        expect(array_column($page2->json('data'), 'id'))->toBe([$a])
            ->and($page2->json('meta.next_cursor'))->toBeNull();

        expect(array_column($this->getJson('/v1/plans?status=saved', bearer($token))->json('data'), 'id'))->toBe([$b])
            ->and(array_column($this->getJson('/v1/plans?externalRef=CRM-7', bearer($token))->json('data'), 'id'))->toBe([$b])
            ->and(array_column($this->getJson('/v1/plans?startFrom=2027-04-01&startTo=2027-04-30', bearer($token))->json('data'), 'id'))->toBe([$b])
            ->and(array_column($this->getJson('/v1/plans?startFrom=2027-04-01', bearer($token))->json('data'), 'id'))->toBe([$c, $b]);
    });

    it('validates filters and needs plans:read', function (): void {
        $token = issueToken();
        foreach (['status=bogus', 'startFrom=03-03-2027', 'startFrom=2027-05-01&startTo=2027-04-01', 'limit=0', 'limit=101'] as $query) {
            $this->getJson("/v1/plans?{$query}", bearer($token))->assertStatus(422);
        }
        $this->getJson('/v1/plans', bearer(issueToken(['plans:write'])))->assertForbidden();
    });
});

describe('monitoring saved plans', function (): void {
    it('watches only destinations of saved plans that have not ended', function (): void {
        $token = issueToken();
        $quoted = lcPost($this, $token, 'watch-0001')->json('data.id');
        $saved = lcPost($this, $token, 'watch-0002', ['region' => 'ID', 'budget' => ['amount' => 45000000, 'currency' => 'IDR']])->json('data.id');
        $this->patchJson("/v1/plans/{$saved}", ['status' => 'saved'], bearer($token))->assertOk();

        $watched = app(WatchedDestinations::class);
        $savedDestinations = Plan::query()->withoutGlobalScopes()->findOrFail($saved)->days()->distinct()->pluck('destination_id')->sort()->values()->all();
        $quotedDestinations = Plan::query()->withoutGlobalScopes()->findOrFail($quoted)->days()->distinct()->pluck('destination_id')->all();

        expect($watched)->toBeInstanceOf(SavedPlanDestinations::class)
            ->and($watched->upcoming())->toBe($savedDestinations)
            ->and(array_intersect($watched->upcoming(), $quotedDestinations))->toBe([])
            ->and($watched->startingWithin(16))->toBe([]); // starts in ~7 weeks
    });

    it('raises plan.price_changed once when the price moves more than 5%, and not for smaller moves', function (): void {
        Event::fake([PlanPriceChanged::class, PlanRiskChanged::class]);
        $token = issueToken();
        $id = lcPost($this, $token, 'price-0001')->json('data.id');
        $this->patchJson("/v1/plans/{$id}", ['status' => 'saved', 'externalRef' => 'CRM-9'], bearer($token))->assertOk();
        $plan = Plan::query()->withoutGlobalScopes()->findOrFail($id);
        $selling = $plan->selling_price_minor;

        // 3% below the current price: no notice.
        $plan->forceFill(['monitored_price_minor' => intdiv($selling * 97, 100)])->save();
        expect(app(PlanRechecker::class)->recheck())->toMatchArray(['plans' => 1, 'priceChanged' => 0]);

        // 10% below: one notice, and the baseline moves to the new price.
        $plan->forceFill(['monitored_price_minor' => intdiv($selling * 90, 100)])->save();
        expect(app(PlanRechecker::class)->recheck())->toMatchArray(['plans' => 1, 'priceChanged' => 1])
            ->and(app(PlanRechecker::class)->recheck())->toMatchArray(['priceChanged' => 0]);

        Event::assertDispatchedTimes(PlanPriceChanged::class, 1);
        Event::assertDispatched(PlanPriceChanged::class, fn (PlanPriceChanged $event): bool => $event->agencyId === $plan->agency_id
            && $event->data['planId'] === $id
            && $event->data['externalRef'] === 'CRM-9'
            && $event->data['sellingPrice']['amount'] === $selling
            && $event->data['sellingPrice']['priceSource'] === 'simulated'
            && $event->data['changePercent'] > 5);
        Event::assertNotDispatched(PlanRiskChanged::class);
        expect($plan->refresh()->monitored_price_minor)->toBe($selling)
            ->and($plan->selling_price_minor)->toBe($selling) // the quote itself is untouched
            ->and($plan->last_checked_at)->not->toBeNull();
    });

    it('skips quoted, archived and started plans', function (): void {
        $token = issueToken();
        lcPost($this, $token, 'skip-0001');
        $archived = lcPost($this, $token, 'skip-0002')->json('data.id');
        $this->patchJson("/v1/plans/{$archived}", ['status' => 'archived'], bearer($token))->assertOk();
        $started = lcPost($this, $token, 'skip-0003')->json('data.id');
        $this->patchJson("/v1/plans/{$started}", ['status' => 'saved'], bearer($token))->assertOk();
        CarbonImmutable::setTestNow('2027-03-03 08:00:00');

        expect(app(PlanRechecker::class)->recheck()['plans'])->toBe(0);
    });
});
