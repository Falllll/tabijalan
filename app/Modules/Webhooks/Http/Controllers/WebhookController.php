<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Http\Controllers;

use App\Modules\Webhooks\Delivery\DeliverWebhook;
use App\Modules\Webhooks\Delivery\WebhookDispatcher;
use App\Modules\Webhooks\Delivery\WebhookEvents;
use App\Modules\Webhooks\Http\Requests\CreateWebhookRequest;
use App\Modules\Webhooks\Http\Resources\WebhookEndpointResource;
use App\Modules\Webhooks\Models\WebhookDelivery;
use App\Modules\Webhooks\Models\WebhookEndpoint;
use App\Modules\Webhooks\Security\UnsafeWebhookUrl;
use App\Modules\Webhooks\Security\UrlGuard;
use App\Shared\Tenancy\CurrentTenant;
use App\Shared\Webhooks\WebhookSignature;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;

final class WebhookController
{
    public function __construct(private readonly CurrentTenant $tenant) {}

    public function index(): AnonymousResourceCollection
    {
        $this->agencyId();

        return WebhookEndpointResource::collection(WebhookEndpoint::query()->orderBy('created_at')->orderBy('id')->get());
    }

    /** Registers an endpoint. The signing secret is in this response only. */
    public function store(CreateWebhookRequest $request, UrlGuard $guard): JsonResponse
    {
        $agencyId = $this->agencyId();

        try {
            $guard->check($request->url());
        } catch (UnsafeWebhookUrl $exception) {
            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        }

        $max = Config::get('webhooks.max_endpoints_per_agency', 10);
        if (WebhookEndpoint::query()->count() >= (is_int($max) ? $max : 10)) {
            throw ValidationException::withMessages(['url' => 'An agency can register at most '.(is_int($max) ? $max : 10).' webhook endpoints.']);
        }

        $secret = 'whsec_'.bin2hex(random_bytes(24));
        $endpoint = new WebhookEndpoint;
        $endpoint->forceFill([
            'agency_id' => $agencyId,
            'url' => $request->url(),
            'secret' => $secret,
            'events' => $request->events(),
        ])->save();

        return (new WebhookEndpointResource($endpoint))->additional(['secret' => $secret, 'signature' => [
            'header' => WebhookSignature::HEADER,
            'format' => 't=<unix seconds>,v1=<hex HMAC-SHA256 of "<t>.<raw body>" with this secret>',
            'note' => 'Store the secret now: it is not shown again.',
        ]])->response()->setStatusCode(201);
    }

    public function destroy(string $id): Response
    {
        $this->agencyId();
        WebhookEndpoint::query()->findOrFail($id)->delete();

        return response()->noContent();
    }

    /** Sends a signed "ping" right away and reports the first attempt (retries follow the normal schedule). */
    public function test(string $id, WebhookDispatcher $dispatcher): JsonResponse
    {
        $this->agencyId();
        $endpoint = WebhookEndpoint::query()->findOrFail($id);

        $delivery = $dispatcher->create($endpoint, WebhookEvents::PING, [
            'message' => 'Tabijalan webhook test.',
            'endpointId' => $endpoint->id,
            'sentAt' => CarbonImmutable::now()->utc()->format('Y-m-d\TH:i:s\Z'),
        ]);
        DeliverWebhook::dispatchSync($delivery->id);
        $delivery = WebhookDelivery::query()->findOrFail($delivery->id);

        return new JsonResponse(['data' => [
            'deliveryId' => $delivery->id,
            'event' => $delivery->event,
            'delivered' => $delivery->delivered_at !== null,
            'status' => $delivery->last_status,
            'error' => $delivery->last_error,
            'nextAttemptAt' => $delivery->next_attempt_at?->utc()->format('Y-m-d\TH:i:s\Z'),
        ]], 202);
    }

    private function agencyId(): string
    {
        return $this->tenant->id() ?? throw new AuthenticationException;
    }
}
