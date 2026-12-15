<?php

declare(strict_types=1);

use App\Modules\Agencies\AgenciesServiceProvider;
use App\Modules\Catalogue\CatalogueServiceProvider;
use App\Modules\Conditions\ConditionsServiceProvider;
use App\Modules\Planning\PlanningServiceProvider;
use App\Modules\Pricing\PricingServiceProvider;
use App\Modules\Webhooks\WebhooksServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AgenciesServiceProvider::class,
    CatalogueServiceProvider::class,
    ConditionsServiceProvider::class,
    PricingServiceProvider::class,
    PlanningServiceProvider::class,
    WebhooksServiceProvider::class,
];
