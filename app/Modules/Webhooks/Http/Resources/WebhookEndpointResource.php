<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Http\Resources;

use App\Modules\Webhooks\Models\WebhookEndpoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An endpoint without its secret (the secret is only in the 201 of POST /v1/webhooks).
 *
 * @mixin WebhookEndpoint
 */
final class WebhookEndpointResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'events' => $this->events,
            'enabled' => $this->disabled_at === null,
            'disabledAt' => $this->disabled_at?->utc()->format('Y-m-d\TH:i:s\Z'),
            'createdAt' => $this->created_at?->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
