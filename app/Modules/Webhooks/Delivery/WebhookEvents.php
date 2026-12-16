<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Delivery;

use App\Shared\Events\PlanPriceChanged;
use App\Shared\Events\PlanRiskChanged;

final class WebhookEvents
{
    public const string PING = 'ping';

    /** Events an endpoint can subscribe to. */
    public const array SUBSCRIBABLE = [PlanRiskChanged::NAME, PlanPriceChanged::NAME];
}
