<?php

declare(strict_types=1);

namespace App\Modules\Agencies;

use App\Modules\Agencies\Console\CreateAgencyCommand;
use App\Modules\Agencies\Console\IssueTokenCommand;
use App\Modules\Agencies\Console\ListTokensCommand;
use App\Modules\Agencies\Console\RevokeTokenCommand;
use App\Modules\Agencies\Enums\Tier;
use App\Modules\Agencies\Models\Agency;
use App\Modules\Agencies\Tenancy\AgencyTenant;
use App\Shared\Tenancy\CurrentTenant;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AgenciesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CurrentTenant::class, AgencyTenant::class);
    }

    public function boot(): void
    {
        // Polymorphic columns (personal_access_tokens.tokenable_type) store "agency",
        // never a PHP class name, so classes can move without a data migration.
        Relation::enforceMorphMap(['agency' => Agency::class]);

        // Per agency: free 60/min, pro 600/min. Requests without a token are limited per IP.
        RateLimiter::for('agency', function (Request $request): Limit {
            $agency = $request->user();

            return $agency instanceof Agency
                ? Limit::perMinute($agency->tier->requestsPerMinute())->by('agency:'.$agency->id)
                : Limit::perMinute(Tier::Free->requestsPerMinute())->by('ip:'.$request->ip());
        });

        if (! $this->app->routesAreCached()) {
            Route::middleware('api')->prefix('v1')->group(__DIR__.'/routes.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                CreateAgencyCommand::class,
                IssueTokenCommand::class,
                ListTokensCommand::class,
                RevokeTokenCommand::class,
            ]);
        }
    }
}
