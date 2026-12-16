<?php

declare(strict_types=1);

use App\Modules\Agencies\Models\Agency;
use App\Modules\Conditions\Contracts\AlertLevel;
use App\Modules\Conditions\Contracts\HazardEvent;
use App\Modules\Conditions\Contracts\HazardProvider;
use App\Modules\Conditions\Contracts\WeatherProvider;
use App\Modules\Conditions\Fakes\FakeHazardProvider;
use App\Modules\Conditions\Fakes\FakeWeatherProvider;
use App\Modules\Conditions\Models\ConditionSync;
use App\Modules\Conditions\Services\HazardPoller;
use App\Modules\Planning\Models\Plan;
use App\Modules\Webhooks\Delivery\DeliverWebhook;
use App\Modules\Webhooks\Delivery\WebhookDispatcher;
use App\Modules\Webhooks\Models\WebhookAttempt;
use App\Modules\Webhooks\Models\WebhookDelivery;
use App\Modules\Webhooks\Models\WebhookEndpoint;
use App\Modules\Webhooks\Security\HostResolver;
use App\Modules\Webhooks\Security\UrlGuard;
use App\Shared\Events\PlanRiskChanged;
use App\Shared\Webhooks\WebhookSignature;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

const HOOK_URL = 'https://hooks.example.com/tabijalan';

beforeEach(function (): void {
    Http::preventStrayRequests();
    $this->dns = new class implements HostResolver
    {
        /** @var array<string, list<string>> */
        public array $answers = ['hooks.example.com' => ['93.184.215.14'], 'internal.example.com' => ['10.0.0.5']];

        public function resolve(string $host): array
        {
            return $this->answers[$host] ?? [];
        }
    };
    app()->instance(HostResolver::class, $this->dns);
});

function hookEndpoint(Agency $agency, array $events = ['plan.risk_changed'], string $url = HOOK_URL): WebhookEndpoint
{
    $endpoint = new WebhookEndpoint;
    $endpoint->forceFill(['agency_id' => $agency->id, 'url' => $url, 'secret' => 'whsec_unit', 'events' => $events])->save();

    return $endpoint;
}

describe('/v1/webhooks', function (): void {
    it('registers an endpoint, shows the secret once, stores it encrypted, lists and deletes', function (): void {
        $token = issueToken();

        $created = $this->postJson('/v1/webhooks', ['url' => HOOK_URL, 'events' => ['plan.risk_changed', 'plan.price_changed']], bearer($token))
            ->assertCreated()
            ->assertJsonPath('data.url', HOOK_URL)
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('signature.header', 'X-Signature');
        $secret = $created->json('secret');
        $id = $created->json('data.id');

        expect($secret)->toStartWith('whsec_')
            ->and(DB::table('webhook_endpoints')->value('secret'))->not->toContain($secret)
            ->and(WebhookEndpoint::query()->withoutGlobalScopes()->sole()->secret)->toBe($secret);

        $list = $this->getJson('/v1/webhooks', bearer($token))->assertOk()->assertJsonCount(1, 'data');
        expect($list->getContent())->not->toContain($secret)->not->toContain('"secret"');

        $this->deleteJson("/v1/webhooks/{$id}", [], bearer($token))->assertNoContent();
        $this->getJson('/v1/webhooks', bearer($token))->assertJsonCount(0, 'data');
    });

    it('refuses private, http, unresolvable and unknown-event registrations with 422', function (): void {
        $token = issueToken();

        foreach ([
            ['url' => 'https://internal.example.com/hook', 'events' => ['plan.risk_changed']],
            ['url' => 'https://127.0.0.1/hook', 'events' => ['plan.risk_changed']],
            ['url' => 'https://169.254.169.254/latest', 'events' => ['plan.risk_changed']],
            ['url' => 'http://hooks.example.com/hook', 'events' => ['plan.risk_changed']],
            ['url' => 'https://nowhere.example.com/hook', 'events' => ['plan.risk_changed']],
            ['url' => HOOK_URL, 'events' => ['plan.deleted']],
            ['url' => HOOK_URL, 'events' => []],
            ['url' => 'ftp://hooks.example.com/x', 'events' => ['plan.risk_changed']],
        ] as $body) {
            $this->postJson('/v1/webhooks', $body, bearer($token))
                ->assertStatus(422)->assertHeader('Content-Type', 'application/problem+json');
        }

        expect(WebhookEndpoint::query()->withoutGlobalScopes()->count())->toBe(0);
    });

    it('keeps endpoints per agency: no listing, deleting or testing another agency\'s endpoint', function (): void {
        $other = hookEndpoint(Agency::factory()->create());
        $token = issueToken();

        $this->getJson('/v1/webhooks', bearer($token))->assertOk()->assertJsonCount(0, 'data');
        $this->deleteJson("/v1/webhooks/{$other->id}", [], bearer($token))->assertNotFound();
        $this->postJson("/v1/webhooks/{$other->id}/test", [], bearer($token))->assertNotFound();
        expect(WebhookEndpoint::query()->withoutGlobalScopes()->count())->toBe(1);
    });

    it('requires webhooks:manage', function (): void {
        $this->getJson('/v1/webhooks', bearer(issueToken(['plans:read', 'plans:write'])))->assertForbidden();
    });

    it('sends a signed ping on test and reports the attempt', function (): void {
        Http::fake([HOOK_URL => Http::response('ok', 200)]);
        $agency = Agency::factory()->create();
        $endpoint = hookEndpoint($agency);

        $this->postJson("/v1/webhooks/{$endpoint->id}/test", [], bearer(issueToken(null, $agency)))
            ->assertStatus(202)
            ->assertJsonPath('data.event', 'ping')
            ->assertJsonPath('data.delivered', true)
            ->assertJsonPath('data.status', 200);

        Http::assertSent(fn (Request $request): bool => $request->url() === HOOK_URL
            && WebhookSignature::verify($request->header('X-Signature')[0] ?? '', $request->body(), 'whsec_unit', time())
            && json_decode($request->body(), true)['type'] === 'ping');
    });
});

describe('delivery', function (): void {
    it('retries at 1 min, 5 min, 30 min, 2 h and 12 h, records every attempt, then disables the endpoint', function (): void {
        CarbonImmutable::setTestNow('2027-01-10 09:00:00');
        Queue::fake();
        Http::fake([HOOK_URL => Http::response('down', 500)]);
        $endpoint = hookEndpoint(Agency::factory()->create());
        $delivery = app(WebhookDispatcher::class)->create($endpoint, 'plan.risk_changed', ['planId' => 'x']);

        $waits = [];
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            (new DeliverWebhook($delivery->id))->handle(app(UrlGuard::class));
            $delivery->refresh();

            if ($delivery->next_attempt_at !== null) {
                $waits[] = (int) CarbonImmutable::now()->diffInSeconds($delivery->next_attempt_at);
                CarbonImmutable::setTestNow($delivery->next_attempt_at);
            }
        }

        expect($waits)->toBe([60, 300, 1800, 7200, 43200])
            ->and($delivery->attempts)->toBe(6)
            ->and($delivery->failed_at)->not->toBeNull()
            ->and($delivery->delivered_at)->toBeNull()
            ->and(WebhookAttempt::query()->where('webhook_delivery_id', $delivery->id)->pluck('status')->all())->toBe([500, 500, 500, 500, 500, 500])
            ->and($endpoint->refresh()->disabled_at)->not->toBeNull();
        Queue::assertPushed(DeliverWebhook::class, 5);
        Http::assertSentCount(6);

        // A disabled endpoint receives nothing new.
        expect(app(WebhookDispatcher::class)->dispatch($endpoint->agency_id, 'plan.risk_changed', []))->toBe(0);
        CarbonImmutable::setTestNow();
    });

    it('stops at the first 2xx and does not follow redirects', function (): void {
        Queue::fake();
        $endpoint = hookEndpoint(Agency::factory()->create());

        Http::fake([HOOK_URL => Http::response('', 302, ['Location' => 'http://169.254.169.254/'])]);
        $delivery = app(WebhookDispatcher::class)->create($endpoint, 'plan.risk_changed', []);
        (new DeliverWebhook($delivery->id))->handle(app(UrlGuard::class));
        expect($delivery->refresh()->last_error)->toBe('Redirects are not followed.')
            ->and($delivery->delivered_at)->toBeNull();
        Http::assertSentCount(1);
    });

    it('checks the host again before each send (DNS rebinding) and sends nothing to a private address', function (): void {
        Queue::fake();
        Http::fake();
        $endpoint = hookEndpoint(Agency::factory()->create());
        $delivery = app(WebhookDispatcher::class)->create($endpoint, 'plan.risk_changed', []);
        $this->dns->answers['hooks.example.com'] = ['127.0.0.1'];

        (new DeliverWebhook($delivery->id))->handle(app(UrlGuard::class));

        Http::assertNothingSent();
        expect($delivery->refresh()->last_error)->toContain('Blocked')
            ->and(WebhookAttempt::query()->count())->toBe(1);
        Queue::assertPushed(DeliverWebhook::class, 1);
    });

    it('only queues for subscribed, enabled endpoints of the event\'s agency', function (): void {
        Queue::fake();
        $agency = Agency::factory()->create();
        hookEndpoint($agency, ['plan.risk_changed']);
        hookEndpoint($agency, ['plan.price_changed']);
        hookEndpoint(Agency::factory()->create(), ['plan.risk_changed']);

        PlanRiskChanged::dispatch($agency->id, ['planId' => 'p']);

        Queue::assertPushed(DeliverWebhook::class, 1);
        expect(WebhookDelivery::query()->sole()->payload)->toMatchArray(['type' => 'plan.risk_changed', 'data' => ['planId' => 'p']]);
    });
});

it('sends exactly one signed plan.risk_changed when a new red alert hits a saved plan (M5 done-when)', function (): void {
    $this->seed(DatabaseSeeder::class);
    app()->instance(WeatherProvider::class, new FakeWeatherProvider);
    $hazards = new FakeHazardProvider;
    app()->instance(HazardProvider::class, $hazards);
    ConditionSync::recordSuccess(ConditionSync::HAZARDS);

    $agency = Agency::factory()->create();
    $token = issueToken(null, $agency);
    $start = CarbonImmutable::today()->addDays(30);
    $day3 = $start->addDays(2)->toDateString();

    $planId = $this->postJson('/v1/plans', [
        'region' => 'JP', 'origin' => 'ITM', 'startDate' => $start->toDateString(), 'days' => 18, 'travellers' => 2,
        'budget' => ['amount' => 900000, 'currency' => 'JPY'], 'interests' => ['nature'], 'pace' => 'relaxed', 'hotelTier' => 'mid',
    ], bearer($token) + ['Idempotency-Key' => 'hook-done-0001'])->assertCreated()->json('data.id');
    $this->patchJson("/v1/plans/{$planId}", ['status' => 'saved'], bearer($token))->assertOk()->assertJsonPath('data.status', 'saved');
    $secret = $this->postJson('/v1/webhooks', ['url' => HOOK_URL, 'events' => ['plan.risk_changed']], bearer($token))->assertCreated()->json('secret');
    expect(Plan::query()->withoutGlobalScopes()->findOrFail($planId)->days()->where('day_number', 3)->value('risk_level'))->toBe('low');

    Queue::fake([DeliverWebhook::class]);
    $hazards->events = [new HazardEvent('gdacs', 'EQ-9001', 'earthquake', AlertLevel::Red, 'Earthquake in Japan', 35.05, 135.85, 150,
        CarbonImmutable::parse($day3.' 00:00', 'Asia/Tokyo')->utc(), CarbonImmutable::parse($day3.' 23:00', 'Asia/Tokyo')->utc(),
        'https://www.gdacs.org/report.aspx?eventid=9001&eventtype=EQ')];

    app(HazardPoller::class)->poll();
    app(HazardPoller::class)->poll(); // unchanged feed: no second notice

    Queue::assertPushed(DeliverWebhook::class, 1);
    $delivery = WebhookDelivery::query()->sole();
    expect($delivery->event)->toBe('plan.risk_changed')
        ->and($delivery->payload['data']['planId'])->toBe($planId)
        ->and($delivery->payload['data']['riskLevel'])->toBe('high')
        ->and($delivery->payload['data']['days'])->toHaveCount(1)
        ->and($delivery->payload['data']['days'][0])->toMatchArray(['dayNumber' => 3, 'date' => $day3, 'previousRiskLevel' => 'low', 'riskLevel' => 'high']);

    Http::fake([HOOK_URL => Http::response('', 204)]);
    (new DeliverWebhook($delivery->id))->handle(app(UrlGuard::class));

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => WebhookSignature::verify($request->header('X-Signature')[0] ?? '', $request->body(), $secret, time())
        && $request->header('X-Event-Id')[0] === $delivery->id
        && json_decode($request->body(), true)['data']['planId'] === $planId);
    expect($delivery->refresh()->delivered_at)->not->toBeNull()
        ->and(Plan::query()->withoutGlobalScopes()->findOrFail($planId)->risk_level)->toBe('high');
});
