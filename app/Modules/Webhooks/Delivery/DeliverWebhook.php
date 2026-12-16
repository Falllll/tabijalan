<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Delivery;

use App\Modules\Webhooks\Models\WebhookAttempt;
use App\Modules\Webhooks\Models\WebhookDelivery;
use App\Modules\Webhooks\Models\WebhookEndpoint;
use App\Modules\Webhooks\Security\UnsafeWebhookUrl;
use App\Modules\Webhooks\Security\UrlGuard;
use App\Shared\Tenancy\TenantScope;
use App\Shared\Webhooks\WebhookSignature;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

/**
 * One delivery attempt. Signed (X-Signature over "t.body"), X-Event-Id = delivery id, timeouts
 * (connect 3 s, total 10 s), no redirects, SSRF check right before sending with the connection
 * pinned to the checked address. A 2xx is success. Failures retry at 1 min, 5 min, 30 min, 2 h,
 * 12 h; after the last one the delivery fails and the endpoint is disabled. Every attempt is logged.
 */
final class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    /** The job retries by re-dispatching itself with a delay, never by queue retries. */
    public int $tries = 1;

    public function __construct(public readonly string $deliveryId) {}

    public function handle(UrlGuard $guard): void
    {
        $delivery = WebhookDelivery::query()->find($this->deliveryId);
        if ($delivery === null || $delivery->delivered_at !== null || $delivery->failed_at !== null) {
            return;
        }

        $endpoint = WebhookEndpoint::query()->withoutGlobalScope(TenantScope::class)->find($delivery->webhook_endpoint_id);
        if ($endpoint === null || $endpoint->disabled_at !== null) {
            $delivery->forceFill(['failed_at' => CarbonImmutable::now(), 'next_attempt_at' => null, 'last_error' => 'Endpoint disabled or removed.'])->save();

            return;
        }

        $attempt = $delivery->attempts + 1;
        $started = hrtime(true);
        [$status, $error] = $this->send($guard, $endpoint, $delivery);
        $durationMs = intdiv(hrtime(true) - $started, 1_000_000);

        (new WebhookAttempt)->forceFill([
            'webhook_delivery_id' => $delivery->id,
            'attempt' => $attempt,
            'status' => $status,
            'error' => $error,
            'duration_ms' => $durationMs,
            'attempted_at' => CarbonImmutable::now(),
        ])->save();

        $delivery->forceFill(['attempts' => $attempt, 'last_status' => $status, 'last_error' => $error]);

        if ($error === null) {
            $delivery->forceFill(['delivered_at' => CarbonImmutable::now(), 'next_attempt_at' => null])->save();

            return;
        }

        $schedule = self::retrySchedule();
        if ($attempt <= count($schedule)) {
            $next = CarbonImmutable::now()->addSeconds($schedule[$attempt - 1]);
            $delivery->forceFill(['next_attempt_at' => $next])->save();
            self::dispatch($delivery->id)->delay($next);

            return;
        }

        $delivery->forceFill(['failed_at' => CarbonImmutable::now(), 'next_attempt_at' => null])->save();
        $endpoint->forceFill(['disabled_at' => CarbonImmutable::now()])->save();
    }

    /** @return array{0: int|null, 1: string|null} status, error (null error = delivered) */
    private function send(UrlGuard $guard, WebhookEndpoint $endpoint, WebhookDelivery $delivery): array
    {
        try {
            $resolved = $guard->check($endpoint->url);
        } catch (UnsafeWebhookUrl $exception) {
            return [null, 'Blocked: '.$exception->getMessage()];
        }

        $body = (string) json_encode($delivery->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $timestamp = CarbonImmutable::now()->getTimestamp();

        try {
            $response = Http::withoutRedirecting()
                ->connectTimeout(self::configInt('webhooks.connect_timeout_seconds', 3))
                ->timeout(self::configInt('webhooks.timeout_seconds', 10))
                ->withUserAgent('Tabijalan-Webhooks/1.0')
                ->withHeaders([
                    WebhookSignature::HEADER => WebhookSignature::header($endpoint->secret, $body, $timestamp),
                    'X-Event-Id' => $delivery->id,
                    'X-Event-Type' => $delivery->event,
                ])
                ->when(! $resolved->hostIsIp, fn ($request) => $request->withOptions(['curl' => [CURLOPT_RESOLVE => [$resolved->curlResolve()]]]))
                ->withBody($body, 'application/json')
                ->post($endpoint->url);
        } catch (ConnectionException $exception) {
            return [null, mb_substr('Connection failed: '.$exception->getMessage(), 0, 500)];
        }

        if ($response->successful()) {
            return [$response->status(), null];
        }

        return [$response->status(), $response->redirect() ? 'Redirects are not followed.' : 'Endpoint answered '.$response->status().'.'];
    }

    /** @return list<int> */
    public static function retrySchedule(): array
    {
        $schedule = Config::get('webhooks.retry_after_seconds');

        return is_array($schedule) ? array_values(array_filter($schedule, is_int(...))) : [60, 300, 1800, 7200, 43200];
    }

    private static function configInt(string $key, int $default): int
    {
        $value = Config::get($key, $default);

        return is_int($value) ? $value : $default;
    }
}
