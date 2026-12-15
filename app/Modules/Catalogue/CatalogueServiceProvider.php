<?php

declare(strict_types=1);

namespace App\Modules\Catalogue;

use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Catalogue\Reading\EloquentCatalogueReader;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class CatalogueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CatalogueReader::class, EloquentCatalogueReader::class);
    }

    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            // Same prefix and middleware group as routes/api.php (apiPrefix: 'v1' in bootstrap/app.php).
            Route::middleware('api')->prefix('v1')->group(__DIR__.'/routes.php');
        }
    }
}
