<?php

declare(strict_types=1);

namespace App\Modules\Webhooks;

use App\Modules\Webhooks\Delivery\SendPlanEventWebhooks;
use App\Modules\Webhooks\Security\DnsHostResolver;
use App\Modules\Webhooks\Security\HostResolver;
use App\Modules\Webhooks\Security\UrlGuard;
use App\Shared\Events\PlanPriceChanged;
use App\Shared\Events\PlanRiskChanged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class WebhooksServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(HostResolver::class, DnsHostResolver::class);
        $this->app->bind(UrlGuard::class, fn (): UrlGuard => new UrlGuard(
            $this->app->make(HostResolver::class),
            (bool) config('webhooks.allow_private_hosts'),
        ));
    }

    public function boot(): void
    {
        Event::listen([PlanRiskChanged::class, PlanPriceChanged::class], SendPlanEventWebhooks::class);

        if (! $this->app->routesAreCached()) {
            Route::middleware('api')->prefix('v1')->group(__DIR__.'/routes.php');
        }
    }
}
