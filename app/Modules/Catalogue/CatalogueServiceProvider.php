<?php

declare(strict_types=1);

namespace App\Modules\Catalogue;

use App\Modules\Catalogue\Console\RefreshPhotosCommand;
use App\Modules\Catalogue\Contracts\CatalogueReader;
use App\Modules\Catalogue\Photos\PhotoProvider;
use App\Modules\Catalogue\Photos\UnsplashPhotoProvider;
use App\Modules\Catalogue\Reading\EloquentCatalogueReader;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class CatalogueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CatalogueReader::class, EloquentCatalogueReader::class);
        $this->app->singleton(PhotoProvider::class, fn (): PhotoProvider => new UnsplashPhotoProvider(
            self::configString('services.unsplash.access_key'),
            self::configString('services.unsplash.base_url') ?? 'https://api.unsplash.com',
            self::configString('services.outbound.user_agent') ?? 'Tabijalan/1.0',
            self::configString('services.outbound.ca_bundle'),
        ));
    }

    private static function configString(string $key): ?string
    {
        $value = config($key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([RefreshPhotosCommand::class]);
        }

        if (! $this->app->routesAreCached()) {
            // Same prefix and middleware group as routes/api.php (apiPrefix: 'v1' in bootstrap/app.php).
            Route::middleware('api')->prefix('v1')->group(__DIR__.'/routes.php');
        }
    }
}
