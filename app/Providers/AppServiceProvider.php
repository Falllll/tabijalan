<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\OpenApi\ProblemJsonDocument;
use Dedoc\Scramble\Scramble;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // OpenAPI (Scramble): errors documented as problem+json.
        Scramble::configure()->withDocumentTransformers(ProblemJsonDocument::class);
    }
}
