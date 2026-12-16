<?php

declare(strict_types=1);

use App\Modules\Agencies\Models\Agency;
use App\Modules\Agencies\Tenancy\AgencyScope;
use App\Modules\Catalogue\Models\Destination;
use App\Modules\Planning\Http\Requests\PlanRequest;
use App\Modules\Planning\Models\Plan;
use App\Modules\Planning\Planner\TripPlanner;
use App\Modules\Planning\Services\PlanService;
use App\Modules\Planning\Services\RequestHash;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

/** @param  array<string, mixed>  $overrides */
function planBody(array $overrides = []): array
{
    return array_replace([
        'region' => 'JP',
        'origin' => 'CGK',
        // A fixed weekday ~3 months out keeps prices stable within a test run.
        'startDate' => CarbonImmutable::today()->addDays(90)->toDateString(),
        'days' => 6,
        'travellers' => 2,
        'budget' => ['amount' => 45000000, 'currency' => 'IDR'],
        'interests' => ['culture', 'food'],
        'pace' => 'normal',
        'hotelTier' => 'mid',
    ], $overrides);
}

function postPlan(object $test, string $token, array $body, ?string $key = 'demo-0001'): TestResponse
{
    $headers = bearer($token);
    if ($key !== null) {
        $headers['Idempotency-Key'] = $key;
    }

    return $test->postJson('/v1/plans', $body, $headers);
}

/** Sum of every item cost in a plan response. */
function itemTotal(TestResponse $response): int
{
    return collect($response->json('data.days'))->flatMap(fn (array $day) => $day['items'])->sum('cost.amount');
}

describe('POST /v1/plans', function (): void {
    it('builds a 6-day Japan plan with costs, selling price and margin', function (): void {
        $response = postPlan($this, issueToken(), planBody())
            ->assertCreated()
            ->assertHeaderMissing('Idempotent-Replayed')
            ->assertJsonPath('data.region', 'JP')
            ->assertJsonPath('data.currency', 'IDR')
            ->assertJsonPath('data.travellers', 2)
            ->assertJsonPath('data.status', 'quoted')
            ->assertJsonPath('data.riskLevel', null)
            ->assertJsonCount(6, 'data.days')
            ->assertJsonCount(3, 'data.cities');

        $data = $response->json('data');
        $days = collect($data['days']);

        // Dates are consecutive and the plan spans them.
        expect($data['startDate'])->toBe(planBody()['startDate'])
            ->and($data['endDate'])->toBe(CarbonImmutable::parse($data['startDate'])->addDays(5)->toDateString())
            ->and($days->pluck('date')->all())->toBe(collect(range(0, 5))->map(fn ($i) => CarbonImmutable::parse($data['startDate'])->addDays($i)->toDateString())->all());

        // Flights out on day 1 and home on day 6, hotels on 5 nights, meals every day.
        expect($days->first()['items'][0]['kind'])->toBe('flight')
            ->and($days->first()['items'][0]['title'])->toStartWith('Flight CGK')
            ->and(collect($days->last()['items'])->last()['kind'])->toBe('flight')
            ->and(collect($days->last()['items'])->last()['title'])->toEndWith('→ CGK')
            ->and($days->flatMap(fn ($d) => $d['items'])->where('kind', 'hotel')->count())->toBe(5)
            ->and($days->flatMap(fn ($d) => $d['items'])->where('kind', 'meal')->count())->toBe(6)
            ->and($days->flatMap(fn ($d) => $d['items'])->where('kind', 'transport')->count())->toBe(2)
            ->and($days->flatMap(fn ($d) => $d['items'])->where('kind', 'attraction')->count())->toBeGreaterThan(6);

        // Every day: destination, summary; no hazard poll has run in this test, so risk is not
        // assessed and says why; every item priced and labelled.
        foreach ($data['days'] as $day) {
            expect($day['riskLevel'])->toBeNull()
                ->and(collect($day['flags'])->pluck('type')->all())->toBe(['conditions_unavailable'])
                ->and($day['summary'])->not->toBeEmpty()
                ->and($day['destination']['slug'])->toBeIn(['tokyo', 'kyoto', 'osaka', 'hiroshima', 'sapporo', 'naha']);

            foreach ($day['items'] as $item) {
                expect($item['priceSource'])->toBe('simulated')
                    ->and($item['cost']['currency'])->toBe('IDR')
                    ->and($item['cost']['priceSource'])->toBe('simulated')
                    ->and($item['cost']['amount'])->toBeInt()->toBeGreaterThanOrEqual(0);
            }
        }

        // Totals: cost is the sum of the items; 15% default markup; margin = selling - cost.
        $cost = $data['cost']['amount'];
        expect($cost)->toBe(itemTotal($response))
            ->and($data['sellingPrice']['amount'])->toBe(intdiv(2 * $cost * 11500 + 10000, 20000))
            ->and($data['margin']['amount'])->toBe($data['sellingPrice']['amount'] - $cost)
            ->and($data['overBudget'])->toBe($data['sellingPrice']['amount'] > 45000000)
            ->and($data['budgetGap']['amount'])->toBe(max(0, $data['sellingPrice']['amount'] - 45000000));

        foreach (['cost', 'sellingPrice', 'margin', 'budget', 'budgetGap'] as $money) {
            expect($data[$money]['priceSource'])->toBe('simulated');
        }

        // Every chosen city explains itself; timestamps are UTC with Z.
        foreach ($data['cities'] as $city) {
            expect($city['reasons'])->not->toBeEmpty()
                ->and($city['reasons'][0])->toStartWith('matches:')
                ->and($city['days'])->toBe(2);
        }
        expect($data['quoteValidUntil'])->toMatch('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/');
    });

    it('builds an Indonesia plan in Indonesian with the agency locale', function (): void {
        $agency = Agency::factory()->create(['locale' => 'id']);

        $response = postPlan($this, issueToken(null, $agency), planBody([
            'region' => 'ID', 'origin' => 'SUB', 'days' => 4, 'travellers' => 3,
            'budget' => ['amount' => 20000000, 'currency' => 'IDR'],
            'interests' => ['beach', 'nature'], 'pace' => 'relaxed', 'hotelTier' => 'budget',
        ]))->assertCreated()->assertJsonPath('data.locale', 'id');

        $days = collect($response->json('data.days'));
        expect($days)->toHaveCount(4)
            ->and($days->pluck('destination.slug')->unique()->all())->each->toBeIn(['labuan-bajo', 'lombok', 'ubud', 'bandung', 'yogyakarta'])
            ->and($days->first()['summary'])->toStartWith('Tiba')
            // 3 travellers need 2 rooms.
            ->and(collect($days->first()['items'])->firstWhere('kind', 'hotel')['title'])->toContain('2 kamar');
    });

    it('lets the request override the agency locale and keeps externalRef', function (): void {
        postPlan($this, issueToken(), planBody(['locale' => 'id', 'externalRef' => 'AGY-2027-0042']))
            ->assertCreated()
            ->assertJsonPath('data.locale', 'id')
            ->assertJsonPath('data.externalRef', 'AGY-2027-0042');
    });

    it('converts every amount into the budget currency', function (string $currency): void {
        $response = postPlan($this, issueToken(), planBody(['budget' => ['amount' => 500000, 'currency' => $currency]]))
            ->assertCreated();

        expect($response->json('data.currency'))->toBe($currency)
            ->and(collect($response->json('data.days'))->flatMap(fn ($d) => $d['items'])->pluck('cost.currency')->unique()->all())->toBe([$currency]);
    })->with(['JPY', 'USD']);

    it('applies the agency markup with half-up rounding and flags an over-budget plan', function (): void {
        $agency = Agency::factory()->create(['markup_bps' => 2050]);

        $data = postPlan($this, issueToken(null, $agency), planBody(['budget' => ['amount' => 1000, 'currency' => 'IDR']]))
            ->assertCreated()
            ->json('data');

        $cost = $data['cost']['amount'];
        $selling = intdiv(2 * $cost * 12050 + 10000, 20000);

        expect($data['sellingPrice']['amount'])->toBe($selling)
            ->and($data['margin']['amount'])->toBe($selling - $cost)
            ->and($data['overBudget'])->toBeTrue()
            ->and($data['budgetGap']['amount'])->toBe($selling - 1000);
    });

    it('does not flag a plan inside the budget', function (): void {
        postPlan($this, issueToken(), planBody(['budget' => ['amount' => 900000000, 'currency' => 'IDR']]))
            ->assertCreated()
            ->assertJsonPath('data.overBudget', false)
            ->assertJsonPath('data.budgetGap.amount', 0);
    });

    it('fills a city that runs out of matching attractions with free time', function (): void {
        $days = collect(postPlan($this, issueToken(), planBody([
            'region' => 'JP', 'days' => 9, 'interests' => ['beach'], 'pace' => 'packed',
        ]))->assertCreated()->json('data.days'));

        // Only Naha matches "beach", and it has one beach attraction.
        expect($days->pluck('destination.slug')->unique()->all())->toBe(['naha'])
            ->and($days->flatMap(fn ($d) => $d['items'])->where('kind', 'attraction')->count())->toBe(1)
            // Every day wants more beach attractions than Naha has, so every day gets free time.
            ->and($days->flatMap(fn ($d) => $d['items'])->where('kind', 'free_time')->count())->toBe(9);
    });

    it('returns 422 when no destination matches the interests', function (): void {
        // Naha is the only Japanese destination tagged "beach"; without it nothing matches.
        Destination::query()->where('slug', 'naha')->update(['tags' => json_encode(['culture'])]);

        postPlan($this, issueToken(), planBody(['interests' => ['beach']]))
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:tabijalan:problem:no-matching-destinations');
    });
});

describe('validation', function (): void {
    it('rejects invalid input with 422 problem+json and field errors', function (array $overrides, string $field): void {
        postPlan($this, issueToken(), planBody($overrides))
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:tabijalan:problem:validation-failed')
            ->assertJsonStructure(['errors' => [$field]]);

        expect(Plan::query()->withoutGlobalScope(AgencyScope::class)->count())->toBe(0);
    })->with([
        'unknown region' => [['region' => 'FR'], 'region'],
        'unknown origin' => [['origin' => 'XXX'], 'origin'],
        'origin not 3 letters' => [['origin' => 'CGKX'], 'origin'],
        'start date today' => [['startDate' => CarbonImmutable::today()->toDateString()], 'startDate'],
        'start date past' => [['startDate' => '2020-01-01'], 'startDate'],
        'start date over a year out' => [['startDate' => CarbonImmutable::today()->addYear()->addDay()->toDateString()], 'startDate'],
        'start date wrong format' => [['startDate' => '01/04/2027'], 'startDate'],
        'zero days' => [['days' => 0], 'days'],
        '22 days' => [['days' => 22], 'days'],
        'fractional days' => [['days' => 2.5], 'days'],
        'zero travellers' => [['travellers' => 0], 'travellers'],
        '51 travellers' => [['travellers' => 51], 'travellers'],
        'zero budget' => [['budget' => ['amount' => 0, 'currency' => 'IDR']], 'budget.amount'],
        'decimal budget' => [['budget' => ['amount' => 10.5, 'currency' => 'IDR']], 'budget.amount'],
        'huge budget' => [['budget' => ['amount' => 10 ** 15, 'currency' => 'IDR']], 'budget.amount'],
        'unknown currency' => [['budget' => ['amount' => 100, 'currency' => 'EUR']], 'budget.currency'],
        'extra budget key' => [['budget' => ['amount' => 100, 'currency' => 'IDR', 'fx' => 1]], 'budget'],
        'no interests' => [['interests' => []], 'interests'],
        'six interests' => [['interests' => ['culture', 'food', 'nature', 'beach', 'history', 'family']], 'interests'],
        'unknown interest' => [['interests' => ['skiing']], 'interests.0'],
        'duplicate interest' => [['interests' => ['food', 'food']], 'interests.0'],
        'interests as object' => [['interests' => ['a' => 'food']], 'interests'],
        'unknown pace' => [['pace' => 'slow'], 'pace'],
        'unknown hotel tier' => [['hotelTier' => 'hostel'], 'hotelTier'],
        'unknown locale' => [['locale' => 'ja'], 'locale'],
        'external ref too long' => [['externalRef' => str_repeat('x', 65)], 'externalRef'],
    ]);

    it('requires every field', function (string $field): void {
        $body = planBody();
        unset($body[$field]);

        postPlan($this, issueToken(), $body)->assertStatus(422)->assertJsonStructure(['errors' => [$field]]);
    })->with(['region', 'origin', 'startDate', 'days', 'travellers', 'budget', 'interests', 'pace', 'hotelTier']);
});

describe('auth', function (): void {
    it('returns 401 problem+json without a token', function (): void {
        $this->post('/v1/plans', planBody(), ['Idempotency-Key' => 'demo-0001'])
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json');

        $this->get('/v1/plans/'.Str::uuid())
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json');
    });

    it('returns 403 without plans:write', function (): void {
        postPlan($this, issueToken(['plans:read', 'catalogue:read']), planBody())
            ->assertForbidden()
            ->assertJsonPath('detail', 'This token lacks the required ability: plans:write.');
    });

    it('returns 403 without plans:read', function (): void {
        $id = postPlan($this, issueToken(), planBody())->assertCreated()->json('data.id');

        $this->getJson('/v1/plans/'.$id, bearer(issueToken(['plans:write'])))
            ->assertForbidden()
            ->assertJsonPath('detail', 'This token lacks the required ability: plans:read.');
    });
});

describe('idempotency', function (): void {
    it('creates, replays, rejects a reused key with another body, and requires a key', function (): void {
        $token = issueToken();

        $first = postPlan($this, $token, planBody(), 'demo-0001')->assertCreated();

        $replay = postPlan($this, $token, planBody(), 'demo-0001')
            ->assertOk()
            ->assertHeader('Idempotent-Replayed', 'true');
        expect($replay->json())->toBe($first->json());

        postPlan($this, $token, planBody(['travellers' => 3]), 'demo-0001')
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:tabijalan:problem:idempotency-key-reused');

        postPlan($this, $token, planBody(), null)
            ->assertStatus(400)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:tabijalan:problem:idempotency-key-invalid');

        expect(Plan::query()->withoutGlobalScope(AgencyScope::class)->count())->toBe(1);
    });

    it('treats the same body with keys in another order as the same request', function (): void {
        $token = issueToken();
        postPlan($this, $token, planBody())->assertCreated();

        $reordered = array_reverse(planBody(), true);
        $reordered['budget'] = ['currency' => 'IDR', 'amount' => 45000000];

        postPlan($this, $token, $reordered)->assertOk()->assertHeader('Idempotent-Replayed', 'true');
    });

    it('rejects a malformed key with 400 before validating the body', function (string $key): void {
        postPlan($this, issueToken(), ['nonsense' => true], $key)
            ->assertStatus(400)
            ->assertJsonPath('type', 'urn:tabijalan:problem:idempotency-key-invalid');
    })->with(['short', str_repeat('k', 129), 'has spaces in it', 'semi;colon-key']);

    it('scopes keys per agency', function (): void {
        postPlan($this, issueToken(), planBody(), 'shared-key-1')->assertCreated();
        postPlan($this, issueToken(), planBody(['travellers' => 4]), 'shared-key-1')->assertCreated();
    });

    it('replays the winner when two requests race on the same key', function (): void {
        $agency = Agency::factory()->create();
        $token = issueToken(null, $agency);
        $winner = postPlan($this, $token, planBody(), 'race-key-1')->assertCreated()->json('data.id');

        // The loser passed the "key not used yet" check before the winner committed, so it reaches
        // the insert and hits the unique index on (agency_id, idempotency_key).
        $request = (new PlanRequest)->merge(planBody());
        $request->setContainer(app())->setValidator(validator($request->all(), $request->rules()));
        $input = $request->toInput($agency);
        $draft = app(TripPlanner::class)->plan($input);
        $body = $request->body();

        $result = app(PlanService::class)->store($agency, 'race-key-1', $body, RequestHash::of($body), $input, null, $draft);

        expect($result->replayed)->toBeTrue()
            ->and($result->plan->id)->toBe($winner)
            ->and(Plan::query()->withoutGlobalScope(AgencyScope::class)->count())->toBe(1);
    });
});

describe('GET /v1/plans/{id}', function (): void {
    it('returns the stored plan', function (): void {
        $token = issueToken();
        $created = postPlan($this, $token, planBody())->assertCreated();

        $this->getJson('/v1/plans/'.$created->json('data.id'), bearer($token))
            ->assertOk()
            ->assertExactJson($created->json());
    });

    it('returns 404 for another agency\'s plan, the same as for a missing one', function (): void {
        $id = postPlan($this, issueToken(), planBody())->assertCreated()->json('data.id');
        $otherAgency = issueToken();

        $foreign = $this->getJson('/v1/plans/'.$id, bearer($otherAgency))->assertNotFound();
        $missing = $this->getJson('/v1/plans/'.Str::uuid(), bearer($otherAgency))->assertNotFound();

        expect($foreign->json())->toBe($missing->json())
            ->and($foreign->headers->get('Content-Type'))->toBe('application/problem+json')
            // Regression: the detail used to echo "No query results for model [App\...\Plan] <id>".
            ->and((string) $foreign->getContent())->not->toContain('Plan')->not->toContain($id);
    });

    it('returns 404 for a malformed id', function (): void {
        $this->getJson('/v1/plans/not-a-uuid', bearer(issueToken()))->assertNotFound();
    });
});

describe('determinism and tenancy', function (): void {
    it('prices the same request identically on two fresh databases', function (): void {
        $prices = function (): array {
            $response = postPlan($this, issueToken(), planBody())->assertCreated();

            return [
                $response->json('data.cost'),
                $response->json('data.sellingPrice'),
                collect($response->json('data.days'))->map(fn ($d) => [$d['destination']['slug'], array_map(fn ($i) => [$i['kind'], $i['title'], $i['cost']['amount']], $d['items'])])->all(),
            ];
        };

        $first = $prices();

        // A second, fresh database: every row gone and reseeded, so every id differs. (migrate:fresh
        // cannot run inside the RefreshDatabase transaction on SQLite.) No price may depend on state.
        foreach (['plan_items', 'plan_days', 'plans', 'personal_access_tokens', 'agencies', 'attractions', 'destinations', 'airports', 'regions', 'fx_rates'] as $table) {
            DB::table($table)->delete();
        }
        $this->seed(DatabaseSeeder::class);
        app()->forgetScopedInstances();
        app('auth')->forgetGuards();

        expect(Plan::query()->withoutGlobalScope(AgencyScope::class)->count())->toBe(0)
            ->and($prices())->toBe($first);
    });

    it('fails closed outside a request: the scope hides every plan unless explicitly bypassed', function (): void {
        postPlan($this, issueToken(), planBody())->assertCreated();

        // Like a console command or queued job: no request token, no authenticated agency.
        $this->app->instance('request', new Request);
        app('auth')->forgetGuards();

        expect(Plan::query()->count())->toBe(0)
            ->and(Plan::query()->withoutGlobalScope(AgencyScope::class)->count())->toBe(1);
    });
});

describe('mass assignment', function (): void {
    it('ignores fields the API does not accept and never stores them', function (): void {
        $victim = Agency::factory()->create();

        $data = postPlan($this, issueToken(), planBody([
            'agency_id' => $victim->id,
            'agencyId' => $victim->id,
            'status' => 'saved',
            'markupBps' => 0,
            'cost' => ['amount' => 1, 'currency' => 'IDR'],
            'riskLevel' => 'low',
        ]))->assertCreated()->json('data');

        $plan = Plan::query()->withoutGlobalScope(AgencyScope::class)->findOrFail($data['id']);

        expect($plan->agency_id)->not->toBe($victim->id)
            ->and($data['status'])->toBe('quoted')
            ->and($data['riskLevel'])->toBeNull()
            ->and($data['cost']['amount'])->toBeGreaterThan(1)
            ->and($data['sellingPrice']['amount'])->toBeGreaterThan($data['cost']['amount'])
            ->and(array_keys($plan->request))->not->toContain('agency_id', 'agencyId', 'status', 'markupBps', 'cost', 'riskLevel');
    });
});
