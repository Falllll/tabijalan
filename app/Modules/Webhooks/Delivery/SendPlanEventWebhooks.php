<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Delivery;

use App\Shared\Events\PlanPriceChanged;
use App\Shared\Events\PlanRiskChanged;

/** Listens to the Planning domain events (defined in Shared) and queues webhook deliveries. */
final readonly class SendPlanEventWebhooks
{
    public function __construct(private WebhookDispatcher $dispatcher) {}

    public function handle(PlanRiskChanged|PlanPriceChanged $event): void
    {
        $name = $event instanceof PlanRiskChanged ? PlanRiskChanged::NAME : PlanPriceChanged::NAME;

        $this->dispatcher->dispatch($event->agencyId, $name, $event->data);
    }
}
