<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Delivery;

use App\Modules\Webhooks\Models\WebhookDelivery;
use App\Modules\Webhooks\Models\WebhookEndpoint;
use App\Shared\Tenancy\TenantScope;
use Carbon\CarbonImmutable;

/**
 * Turns an event into one delivery per subscribed, enabled endpoint of the agency and queues it.
 * Runs outside a request (event listeners, jobs), so it filters by agency_id explicitly.
 */
final class WebhookDispatcher
{
    /** @param  array<string, mixed>  $data */
    public function dispatch(string $agencyId, string $event, array $data): int
    {
        $count = 0;

        $endpoints = WebhookEndpoint::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('agency_id', $agencyId)
            ->whereNull('disabled_at')
            ->get();

        foreach ($endpoints as $endpoint) {
            if ($endpoint->wants($event)) {
                DeliverWebhook::dispatch($this->create($endpoint, $event, $data)->id);
                $count++;
            }
        }

        return $count;
    }

    /** @param  array<string, mixed>  $data */
    public function create(WebhookEndpoint $endpoint, string $event, array $data): WebhookDelivery
    {
        $delivery = new WebhookDelivery;
        $id = $delivery->newUniqueId();

        $delivery->forceFill([
            'id' => $id,
            'webhook_endpoint_id' => $endpoint->id,
            'event' => $event,
            'payload' => [
                'id' => $id,
                'type' => $event,
                'createdAt' => CarbonImmutable::now()->utc()->format('Y-m-d\TH:i:s\Z'),
                'data' => $data,
            ],
            'attempts' => 0,
        ])->save();

        return $delivery;
    }
}
