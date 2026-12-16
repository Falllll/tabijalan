<?php

declare(strict_types=1);

use App\Modules\Catalogue\Http\Controllers\DestinationController;
use App\Modules\Catalogue\Http\Controllers\RegionController;
use Illuminate\Support\Facades\Route;

// Loaded by CatalogueServiceProvider under the /v1 prefix and the "api" middleware group.
Route::middleware(['auth:sanctum', 'throttle:agency', 'abilities:catalogue:read'])->group(function (): void {
    Route::get('/regions', RegionController::class)->name('regions.index');
    Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
    Route::get('/destinations/{slug}', [DestinationController::class, 'show'])
        ->where('slug', '[a-z0-9-]+')
        ->name('destinations.show');
});
