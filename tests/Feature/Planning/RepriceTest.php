<?php

declare(strict_types=1);

use App\Modules\Agencies\Enums\Locale;
use App\Modules\Agencies\Models\Agency;
use App\Modules\Catalogue\Contracts\Tag;
use App\Modules\Planning\Enums\Pace;
use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Models\PlanQuote;
use App\Modules\Planning\Planner\PlanInput;
use App\Modules\Planning\Planner\TripPlanner;
use App\Modules\Pricing\Simulation\PriceSimulator;
use App\Shared\Currency;
use App\Shared\Money;
use App\Shared\PriceTier;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    // Frozen clock: prices, curves and the walk depend on "now".
    $this->travelTo(CarbonImmutable::parse('2027-01-10 09:20:00', 'UTC'));
    $this->seed(DatabaseSeeder::class);
    $this->agency = Agency::factory()->create();
    $this->token = issueToken(null, $this->agency);
});

/** @param  array<string, mixed>  $overrides */
function m4Body(array $overrides = []): array
{
    return array_replace([
        'region' => 'JP', 'origin' => 'CGK', 'startDate' => '2027-03-03', 'days' => 6, 'travellers' => 2,
        'budget' => ['amount' => 90000000, 'currency' => 'IDR'], 'interests' => ['culture', 'food'], 'pace' => 'normal', 'hotelTier' => 'mid',
    ], $overrides);
}

function m4Post(object $test, string $token, array $body, string $key): TestResponse
{
    return $test->postJson('/v1/plans', $body, bearer($token) + ['Idempotency-Key' => $key]);
}

function m4Selling(PriceTier $tier, ?int $maxCities = null): int
{
    $input = new PlanInput('JP', 'CGK', CarbonImmutable::parse('2027-03-03'), 6, 2, new Money(1, Currency::IDR),
        [Tag::Culture, Tag::Food], Pace::Normal, $tier, Locale::English, 1500, $maxCities);

    return app(TripPlanner::class)->plan($input)->sellingPrice->amount;
}

describe('budget fitting', function (): void {
    it('downgrades the hotel tier when that fits the budget', function (): void {
        $mid = m4Selling(PriceTier::Mid);
        $budget = m4Selling(PriceTier::Budget);
        expect($budget)->toBeLessThan($mid);

        $response = m4Post($this, $this->token, m4Body(['budget' => ['amount' => $budget + 1, 'currency' => 'IDR']]), 'fit-tier-01')->assertCreated();

        expect($response->json('data.budgetFit'))->toBe([
            'applied' => 'hotel_tier_downgraded', 'originalHotelTier' => 'mid', 'hotelTier' => 'budget', 'originalCityCount' => 3, 'cityCount' => 3,
        ])
            ->and($response->json('data.hotelTier'))->toBe('budget')
            ->and($response->json('data.overBudget'))->toBeFalse()
            ->and($response->json('data.sellingPrice.amount'))->toBeLessThanOrEqual($budget + 1);
    });

    it('drops a city when a cheaper tier is not enough', function (): void {
        $twoCities = m4Selling(PriceTier::Budget, 2);
        expect($twoCities)->toBeLessThan(m4Selling(PriceTier::Budget));

        $response = m4Post($this, $this->token, m4Body(['budget' => ['amount' => $twoCities, 'currency' => 'IDR']]), 'fit-city-01')->assertCreated();

        expect($response->json('data.budgetFit.applied'))->toBe('city_dropped')
            ->and($response->json('data.budgetFit.cityCount'))->toBe(2)
            ->and($response->json('data.cities'))->toHaveCount(2)
            ->and($response->json('data.overBudget'))->toBeFalse();
    });

    it('flags overBudget with the gap when nothing fits, keeping the plan as asked', function (): void {
        $response = m4Post($this, $this->token, m4Body(['budget' => ['amount' => 1000000, 'currency' => 'IDR']]), 'fit-none-01')->assertCreated();

        expect($response->json('data.budgetFit.applied'))->toBeNull()
            ->and($response->json('data.hotelTier'))->toBe('mid')
            ->and($response->json('data.overBudget'))->toBeTrue()
            ->and($response->json('data.budgetGap.amount'))->toBe($response->json('data.sellingPrice.amount') - 1000000);
    });

    it('applies nothing when the plan already fits', function (): void {
        m4Post($this, $this->token, m4Body(), 'fit-ok-0001')->assertCreated()->assertJsonPath('data.budgetFit.applied', null);
    });
});

describe('POST /v1/plans/{id}/reprice', function (): void {
    it('requotes with current prices, returns the diff and keeps the old totals', function (): void {
        $created = m4Post($this, $this->token, m4Body(), 'reprice-0001')->assertCreated();
        $id = $created->json('data.id');
        $oldValid = $created->json('data.quoteValidUntil');

        // A day of simulated price moves later.
        $this->travel(24)->hours();
        app(PriceSimulator::class)->backfill(24, CarbonImmutable::now());

        $response = $this->postJson("/v1/plans/{$id}/reprice", [], bearer($this->token))->assertOk();

        $diff = $response->json('diff');
        expect($diff['previous']['sellingPrice']['amount'])->toBe($created->json('data.sellingPrice.amount'))
            ->and($diff['current']['sellingPrice']['amount'])->toBe($response->json('data.sellingPrice.amount'))
            ->and($diff['change']['sellingPrice']['amount'])->toBe($diff['current']['sellingPrice']['amount'] - $diff['previous']['sellingPrice']['amount'])
            ->and($diff['change']['cost']['priceSource'])->toBe('simulated')
            ->and($diff['items'])->not->toBeEmpty()
            ->and($response->json('data.quoteValidUntil'))->not->toBe($oldValid)
            ->and($response->json('data.cost.amount'))->toBe(collect($response->json('data.days'))->flatMap(fn ($d) => $d['items'])->sum('cost.amount'));

        foreach ($diff['items'] as $item) {
            expect($item['change']['amount'])->toBe(($item['current']['amount'] ?? 0) - ($item['previous']['amount'] ?? 0));
        }

        $quote = PlanQuote::query()->sole();
        expect($quote->plan_id)->toBe($id)
            ->and($quote->selling_price_minor)->toBe($created->json('data.sellingPrice.amount'));

        // The stored plan now holds the new quote.
        $this->getJson("/v1/plans/{$id}", bearer($this->token))->assertJsonPath('data.sellingPrice.amount', $response->json('data.sellingPrice.amount'));
    });

    it('is tenant-scoped and needs plans:write', function (): void {
        $id = m4Post($this, $this->token, m4Body(), 'reprice-0002')->json('data.id');

        $this->postJson("/v1/plans/{$id}/reprice", [], bearer(issueToken()))->assertNotFound();
        $this->postJson("/v1/plans/{$id}/reprice", [], bearer(issueToken(['plans:read'], $this->agency)))->assertForbidden();
        expect(PlanQuote::query()->count())->toBe(0);
    });

    it('refuses plans that already started', function (): void {
        $id = m4Post($this, $this->token, m4Body(['startDate' => '2027-01-12']), 'reprice-0003')->json('data.id');
        $this->travel(3)->days();

        $this->postJson("/v1/plans/{$id}/reprice", [], bearer($this->token))
            ->assertStatus(409)->assertJsonPath('type', 'urn:tabijalan:problem:plan-already-started');
    });
});

describe('GET /v1/plans/{id}/alternatives', function (): void {
    it('shows at least one cheaper date with its margin (M4 done-when)', function (): void {
        $created = m4Post($this, $this->token, m4Body(), 'alt-000001')->assertCreated();
        $id = $created->json('data.id');
        $plansBefore = Plan::query()->withoutGlobalScopes()->count();

        $response = $this->getJson("/v1/plans/{$id}/alternatives", bearer($this->token))->assertOk();
        $alternatives = collect($response->json('data.alternatives'));

        expect($alternatives)->toHaveCount(7)
            ->and($alternatives->pluck('offsetDays')->all())->toBe([-3, -2, -1, 0, 1, 2, 3])
            ->and($alternatives->firstWhere('isPlanDate', true)['sellingPrice']['amount'])->toBe($created->json('data.sellingPrice.amount'))
            ->and($alternatives->where('cheapest', true))->toHaveCount(1)
            ->and($alternatives->where('bestMargin', true))->toHaveCount(1);

        $cheaper = $alternatives->where('cheaperThanPlan', true);
        expect($cheaper)->not->toBeEmpty();

        foreach ($alternatives as $row) {
            expect($row['margin']['amount'])->toBe($row['sellingPrice']['amount'] - $row['cost']['amount'])
                ->and($row['margin']['priceSource'])->toBe('simulated')
                ->and(array_key_exists('riskLevel', $row))->toBeTrue()
                ->and($row['overBudget'])->toBeBool();
        }

        $cheapest = $alternatives->firstWhere('cheapest', true);
        expect($cheapest['sellingPrice']['amount'])->toBe($alternatives->min('sellingPrice.amount'));

        // Nothing persisted.
        expect(Plan::query()->withoutGlobalScopes()->count())->toBe($plansBefore);
    });

    it('skips dates before tomorrow and needs plans:read', function (): void {
        $id = m4Post($this, $this->token, m4Body(['startDate' => '2027-01-12']), 'alt-000002')->json('data.id');

        $dates = collect($this->getJson("/v1/plans/{$id}/alternatives", bearer($this->token))->assertOk()->json('data.alternatives'))->pluck('startDate')->all();
        expect($dates)->toBe(['2027-01-11', '2027-01-12', '2027-01-13', '2027-01-14', '2027-01-15']);

        $this->getJson("/v1/plans/{$id}/alternatives", bearer(issueToken(['plans:write'], $this->agency)))->assertForbidden();
        $this->getJson("/v1/plans/{$id}/alternatives", bearer(issueToken()))->assertNotFound();
    });
});
